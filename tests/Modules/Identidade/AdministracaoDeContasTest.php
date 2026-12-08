<?php

declare(strict_types=1);

namespace Clube\Tests\Modules\Identidade;

use Clube\Kernel\Audit\AuditConnection;
use Clube\Kernel\Audit\AuditSubscriber;
use Clube\Kernel\Auth\SessionAuth;
use Clube\Kernel\Events\EventDispatcher;
use Clube\Kernel\Http\HttpKernel;
use Clube\Kernel\Module\Catalogo;
use Clube\Modules\Identidade\Domain\PapelDeAcesso;
use Clube\Modules\Identidade\Domain\PapelRepository;
use Clube\Modules\Identidade\Domain\Usuario;
use Clube\Modules\Identidade\Domain\UsuarioRepository;
use Clube\Tests\Arquitetura\SistemaCompletoTestCase;
use Clube\Tests\RelogioDeTeste;
use Nyholm\Psr7\ServerRequest;
use PHPUnit\Framework\Attributes\DataProvider;
use Psr\Clock\ClockInterface;
use Psr\Container\ContainerInterface;

/**
 * Administrar contas pela porta HTTP, inclusive as tentativas de ganhar mais acesso do que se
 * tem (ADR 0019).
 */
final class AdministracaoDeContasTest extends SistemaCompletoTestCase
{
    private const int ADMIN = 1;
    private const int CARLOS = 2; // associado, só portal
    private const string SENHA = 'saque e voleio';

    private ContainerInterface $c;
    private UsuarioRepository $usuarios;
    private PapelRepository $papeis;

    protected function setUp(): void
    {
        parent::setUp();
        $this->c = $this->subir(self::modulos());
        $this->c->get(AuditSubscriber::class)->subscribe($this->c->get(EventDispatcher::class));
        $this->usuarios = $this->c->get(UsuarioRepository::class);
        $this->papeis = $this->c->get(PapelRepository::class);
        $this->sessao(self::ADMIN);
    }

    public function testDaContaNovaAtePrimeiraEntrada(): void
    {
        $secretaria = $this->papel('Secretaria');
        [$status, , $ficha] = $this->enviar('/gestao/usuarios', ['nome' => 'Ana Souza', 'email' => 'Ana@Clube.test', 'papeis' => [(string) $secretaria]]);
        self::assertSame(303, $status);
        self::assertStringContainsString('Ainda não tem senha', $this->abrir($ficha)[1]);

        $link = $this->link($ficha);
        $_SESSION = []; // agora é a Ana, em outro aparelho
        self::assertStringContainsString('Olá, Ana', $this->abrir($link)[1]);
        self::assertStringContainsString('Olá, Ana', $this->abrir($link)[1], 'Abrir não gasta o link.');

        self::assertSame(200, $this->criarSenha($link, 'curta')[0]);
        self::assertSame(200, $this->criarSenha($link, self::SENHA, 'outra coisa')[0]);
        self::assertSame([303, '/senha-criada'], [$this->criarSenha($link)[0], '/senha-criada'], 'Os erros não gastaram o link.');
        self::assertSame(404, $this->abrir($link)[0], 'Usado, não vale mais.');
        self::assertSame(404, $this->criarSenha($link)[0]);

        self::assertSame(302, $this->enviar('/entrar', ['meio' => 'senha', 'email' => 'ana@clube.test', 'senha' => self::SENHA])[0]);
        self::assertSame(200, $this->abrir('/associados')[0], 'A Secretaria vê associados...');
        self::assertSame(403, $this->abrir('/gestao/usuarios')[0], '...e não administra contas.');
    }

    public function testLinkVenceESubstituiOAnterior(): void
    {
        $ana = $this->pessoa('Ana Souza', []);
        $primeiro = $this->link('/gestao/usuarios/' . $ana);
        $segundo = $this->link('/gestao/usuarios/' . $ana);
        self::assertSame([404, 200], [$this->abrir($primeiro)[0], $this->abrir($segundo)[0]]);

        // Conta desativada no meio do caminho.
        $this->enviar('/gestao/usuarios/' . $ana . '/situacao', ['situacao' => 'desativada']);
        self::assertSame(404, $this->abrir($segundo)[0]);
        self::assertSame(404, $this->criarSenha($segundo)[0]);
    }

    public function testLinkVence(): void
    {
        self::assertInstanceOf(\DI\Container::class, $this->c);
        $relogio = new RelogioDeTeste('2026-12-08 12:00:00');
        $c = $this->subirCom($relogio);
        $codigo = $c->get(\Clube\Modules\Identidade\Application\GerarLinkDeSenha::class)->executar(self::ADMIN, self::CARLOS, []);

        $relogio->avancar(48 * 3600 - 1);
        self::assertSame(200, $this->abrir('/senha/' . $codigo)[0]);
        $relogio->avancar(2);
        self::assertSame(404, $this->abrir('/senha/' . $codigo)[0]);
    }

    public function testQuemLeAAuditoriaNaoConsegueUsarUmLink(): void
    {
        $link = $this->link('/gestao/usuarios/' . $this->pessoa('Ana Souza', []));
        $this->abrir($link);
        self::assertSame(404, $this->abrir('/senha/' . str_repeat('a', 64))[0]); // recusas ficam na trilha
        $this->abrir('/convite/cvt_00000000000000000000000000000001');

        $trilha = json_encode($this->c->get(AuditConnection::class)->db()->fetchAllAssociative('SELECT * FROM registros_auditoria'));
        self::assertIsString($trilha);
        self::assertStringNotContainsString(basename($link), $trilha);
        self::assertStringNotContainsString('cvt_0000', $trilha);
        self::assertStringNotContainsString(str_repeat('a', 64), $trilha);
        self::assertStringContainsString('{chave}', $trilha);
        self::assertStringContainsString('Link para criar a senha gerado para Ana Souza.', stripslashes($trilha));
    }

    // ------------------------------------------------------------------ ninguém dá o que não tem

    /**
     * Beto pode administrar contas e papéis, mas nada de eventos.
     *
     * @param \Closure(self, int): array{int, string, string} $tentativa
     */
    #[DataProvider('tentativasDeGanharAcesso')]
    public function testQuemAdministraContasNaoPassaDoQueJaPode(\Closure $tentativa): void
    {
        $papel = $this->papeis->salvar(new PapelDeAcesso(
            null,
            'Atendimento',
            null,
            ['identidade.ver', 'identidade.editar', 'identidade.papeis', 'associados.ver'],
        ));
        $beto = $this->pessoa('Beto Lima', [$papel]);
        $antes = $this->retrato();
        $this->sessao($beto);

        [$status, $corpo] = $tentativa($this, $beto);

        self::assertContains($status, [200, 403, 404], 'Nunca aceito (303).');
        self::assertStringNotContainsString('/senha/', $corpo);
        self::assertSame($antes, $this->retrato());
    }

    /**
     * @return iterable<string, array{\Closure(self, int): array{int, string, string}}>
     */
    public static function tentativasDeGanharAcesso(): iterable
    {
        yield 'dar a outro um papel com mais permissões' => [static fn (self $t): array => $t->enviar('/gestao/usuarios', [
            'nome' => 'Cúmplice', 'email' => 'c@clube.test', 'papeis' => [(string) $t->papel('Secretaria')],
        ])];
        yield 'dar a si mesmo outro papel' => [static fn (self $t, int $beto): array => $t->enviar('/gestao/usuarios/' . $beto, [
            'nome' => 'Beto Lima', 'email' => 'beto.lima@clube.test', 'papeis' => [(string) $t->papel('Atendimento'), (string) $t->papel('Secretaria')],
        ])];
        yield 'dar o papel de administrador pelo id' => [static fn (self $t): array => $t->enviar('/gestao/usuarios', [
            'nome' => 'Cúmplice', 'email' => 'c@clube.test', 'papeis' => ['1'],
        ])];
        yield 'aumentar o próprio papel' => [static fn (self $t): array => $t->enviar('/gestao/papeis/' . $t->papel('Atendimento'), [
            'nome' => 'Atendimento', 'permissoes' => ['identidade.ver', 'identidade.editar', 'identidade.papeis', 'associados.ver', 'eventos.excluir'],
        ])];
        yield 'criar um papel com o que não tem' => [static fn (self $t): array => $t->enviar('/gestao/papeis', [
            'nome' => 'Atalho', 'permissoes' => ['auditoria.ver'],
        ])];
        yield 'esvaziar um papel que pode mais' => [static fn (self $t): array => $t->enviar('/gestao/papeis/' . $t->papel('Secretaria'), [
            'nome' => 'Secretaria', 'permissoes' => [],
        ])];
        yield 'excluir um papel que pode mais' => [static fn (self $t): array => $t->enviar('/gestao/papeis/' . $t->papel('Portaria') . '/excluir', [])];
        yield 'trocar o e-mail do administrador' => [static fn (self $t): array => $t->enviar('/gestao/usuarios/1', [
            'nome' => 'Administrador', 'email' => 'beto.novo@clube.test',
        ])];
        yield 'gerar o link de senha do administrador' => [static fn (self $t): array => $t->enviar('/gestao/usuarios/1/link', ['senha' => self::SENHA])];
        yield 'desativar o administrador' => [static fn (self $t): array => $t->enviar('/gestao/usuarios/1/situacao', ['situacao' => 'desativada'])];
        yield 'tornar-se administrador' => [static fn (self $t, int $beto): array => $t->enviar('/gestao/usuarios/' . $beto . '/administrador', [
            'acesso' => 'total', 'senha' => self::SENHA,
        ])];
        yield 'tornar outro administrador' => [static fn (self $t): array => $t->enviar('/gestao/usuarios/3/administrador', [
            'acesso' => 'total', 'senha' => self::SENHA,
        ])];
        yield 'gerar o link de quem pode mais' => [static function (self $t): array {
            $diretora = $t->pessoa('Dora Reis', [$t->papel('Secretaria')]);

            return $t->enviar('/gestao/usuarios/' . $diretora . '/link', []);
        }];
        yield 'pôr papel da equipe na conta de um associado' => [static fn (self $t): array => $t->enviar('/gestao/usuarios/2', [
            'nome' => 'Carlos Andrade', 'email' => 'carlos@clube.test', 'papeis' => [(string) $t->papel('Atendimento')],
        ])];
        yield 'desativar a própria conta' => [static fn (self $t, int $beto): array => $t->enviar('/gestao/usuarios/' . $beto . '/situacao', ['situacao' => 'desativada'])];
    }

    /**
     * Ter todas as permissões não é ser administrador: os módulos que vierem depois também são dele.
     */
    public function testNemQuemTemTodasAsPermissoesMexeNoAdministrador(): void
    {
        $todas = [];
        foreach ($this->c->get(Catalogo::class)->instalados() as $modulo) {
            $todas = [...$todas, ...array_column($modulo->permissoes(), 'nome')];
        }
        $tudo = $this->papeis->salvar(new PapelDeAcesso(null, 'Gerência', null, $todas));
        $beto = $this->pessoa('Beto Lima', [$tudo]);
        $this->sessao($beto);
        $antes = $this->retrato();

        foreach ([
            '/gestao/usuarios/1' => ['nome' => 'Administrador', 'email' => 'beto.novo@clube.test'],
            '/gestao/usuarios/1/link' => ['senha' => self::SENHA],
            '/gestao/usuarios/1/situacao' => ['situacao' => 'desativada'],
            '/gestao/usuarios/1/administrador' => ['acesso' => 'comum', 'senha' => self::SENHA],
            '/gestao/usuarios/' . $beto . '/administrador' => ['acesso' => 'total', 'senha' => self::SENHA],
        ] as $endereco => $campos) {
            [$status, $corpo] = $this->enviar($endereco, $campos);
            self::assertSame(200, $status, $endereco);
            self::assertStringContainsString('administrador', $corpo);
        }
        self::assertSame($antes, $this->retrato());
    }

    public function testNinguemMudaOsPropriosPapeisNemParaMenos(): void
    {
        $papel = $this->papeis->salvar(new PapelDeAcesso(null, 'Atendimento', null, ['identidade.ver', 'identidade.editar', 'associados.ver']));
        $recepcao = $this->papeis->salvar(new PapelDeAcesso(null, 'Recepção', null, ['associados.ver']));
        $beto = $this->pessoa('Beto Lima', [$papel]);
        $this->sessao($beto);
        $dados = ['nome' => 'Beto Lima Filho', 'email' => 'beto.lima@clube.test'];

        self::assertSame(200, $this->enviar('/gestao/usuarios/' . $beto, $dados + ['papeis' => [(string) $papel, (string) $recepcao]])[0]);
        self::assertSame(200, $this->enviar('/gestao/usuarios/' . $beto, $dados)[0]);
        self::assertSame(303, $this->enviar('/gestao/usuarios/' . $beto, $dados + ['papeis' => [(string) $papel]])[0], 'O próprio nome, pode.');
        self::assertSame([$papel], $this->usuarios->porId($beto)?->papeis);
    }

    public function testDentroDoLimiteFunciona(): void
    {
        $papel = $this->papeis->salvar(new PapelDeAcesso(null, 'Atendimento', null, ['identidade.ver', 'identidade.editar', 'associados.ver']));
        $recepcao = $this->papeis->salvar(new PapelDeAcesso(null, 'Recepção', null, ['associados.ver']));
        $this->sessao($this->pessoa('Beto Lima', [$papel]));

        $formulario = $this->abrir('/gestao/usuarios/novo')[1];
        self::assertStringContainsString('Recepção', $formulario);
        self::assertStringNotContainsString('Secretaria', $formulario, 'Só oferece o que pode dar.');
        self::assertSame(303, $this->enviar('/gestao/usuarios', ['nome' => 'Rita Melo', 'email' => 'rita@clube.test', 'papeis' => [(string) $recepcao]])[0]);
    }

    // ------------------------------------------------------------------ administradores

    public function testTornarAdministradorExigeASenhaDeQuemFaz(): void
    {
        $ana = $this->pessoa('Ana Souza', []);
        $endereco = '/gestao/usuarios/' . $ana . '/administrador';

        self::assertSame(200, $this->enviar($endereco, ['acesso' => 'total'])[0]);
        self::assertStringContainsString('não confere', $this->enviar($endereco, ['acesso' => 'total', 'senha' => 'errada'])[1]);
        self::assertFalse($this->usuarios->porId($ana)?->administrador);

        self::assertSame(303, $this->enviar($endereco, ['acesso' => 'total', 'senha' => 'admin123'])[0]);
        self::assertTrue($this->usuarios->porId($ana)?->administrador);

        // Administrador não é desativado direto, e o link dele também pede a senha de quem gera.
        self::assertStringContainsString('retire o acesso', $this->enviar('/gestao/usuarios/' . $ana . '/situacao', ['situacao' => 'desativada'])[1]);
        self::assertStringNotContainsString('href="/senha/', $this->enviar('/gestao/usuarios/' . $ana . '/link', [])[1]);

        self::assertSame(303, $this->enviar($endereco, ['acesso' => 'comum', 'senha' => 'admin123'])[0]);
        self::assertFalse($this->usuarios->porId($ana)?->administrador);
    }

    public function testNuncaFicaSemAdministrador(): void
    {
        $this->enviar('/gestao/usuarios/1/administrador', ['acesso' => 'comum', 'senha' => 'admin123']);
        $this->enviar('/gestao/usuarios/1/situacao', ['situacao' => 'desativada']);

        $admin = $this->usuarios->porId(self::ADMIN);
        self::assertTrue($admin?->administrador && $admin->ativo);
    }

    public function testContaDeAssociadoNaoViraAdministrador(): void
    {
        $resposta = $this->enviar('/gestao/usuarios/2/administrador', ['acesso' => 'total', 'senha' => 'admin123']);

        self::assertStringContainsString('não recebe acesso à área da equipe', $resposta[1]);
        self::assertFalse($this->usuarios->porId(self::CARLOS)?->administrador);
    }

    // ------------------------------------------------------------------ situação da conta

    public function testDesativarTiraAPessoaNaHora(): void
    {
        $ana = $this->pessoa('Ana Souza', [$this->papel('Secretaria')]);
        $this->sessao($ana);
        self::assertSame(200, $this->abrir('/associados')[0]);
        $sessaoDaAna = $_SESSION;

        $this->sessao(self::ADMIN);
        self::assertSame(200, $this->enviar('/gestao/usuarios/' . $ana . '/situacao', [])[0], 'Sem escolha, nada acontece.');
        self::assertTrue($this->usuarios->porId($ana)?->ativo);
        self::assertSame(303, $this->enviar('/gestao/usuarios/' . $ana . '/situacao', ['situacao' => 'desativada'])[0]);

        $_SESSION = $sessaoDaAna;
        self::assertSame(401, $this->abrir('/associados')[0]);

        // Reativada, precisa entrar de novo: a sessão antiga não volta.
        $this->sessao(self::ADMIN);
        $this->enviar('/gestao/usuarios/' . $ana . '/situacao', ['situacao' => 'ativa']);
        $_SESSION = $sessaoDaAna;
        self::assertSame(401, $this->abrir('/associados')[0]);
    }

    public function testAssociadoExcluidoPerdeOAcessoAoPortal(): void
    {
        $this->sessao(self::CARLOS);
        self::assertSame(200, $this->abrir('/portal')[0]);
        $sessaoDoCarlos = $_SESSION;

        $this->sessao(self::ADMIN);
        $this->enviar('/associados/1/excluir', ['justificativa' => 'Pediu desligamento por carta.']);

        $_SESSION = $sessaoDoCarlos;
        self::assertSame(401, $this->abrir('/portal')[0]);
        self::assertFalse($this->usuarios->porId(self::CARLOS)?->ativo);
    }

    public function testAcessoDoAssociadoEUmSo(): void
    {
        self::assertSame('/gestao/usuarios/2', $this->abrir('/gestao/associados/1/acesso')[2], 'Já tem: mostra a conta.');
        self::assertStringContainsString('já tem acesso', $this->enviar('/gestao/associados/1/acesso', ['email' => 'outro@clube.test'])[1]);

        $this->enviar('/associados', ['nome' => 'Lia Prado', 'cpf' => '168.995.350-09', 'email' => 'lia@exemplo.com', 'consentimento' => '1']);
        self::assertStringContainsString('lia@exemplo.com', $this->abrir('/gestao/associados/2/acesso')[1]);
        self::assertStringContainsString('Já existe', $this->enviar('/gestao/associados/2/acesso', ['email' => 'ADMIN@clube.test'])[1]);
        self::assertSame(303, $this->enviar('/gestao/associados/2/acesso', ['email' => 'lia@exemplo.com'])[0]);
        $lia = $this->usuarios->doAssociado(2);
        self::assertFalse($lia === null || $lia->daEquipe());
    }

    // ------------------------------------------------------------------ papéis

    public function testPapelValeNaHoraEFicaNaTrilha(): void
    {
        $portaria = $this->papel('Portaria');
        $ana = $this->pessoa('Ana Souza', [$portaria]);
        $this->sessao($ana);
        self::assertSame(403, $this->abrir('/gestao/setores')[0]);

        $this->sessao(self::ADMIN);
        self::assertSame(303, $this->enviar('/gestao/papeis/' . $portaria, ['nome' => 'Portaria', 'permissoes' => ['setores.ver']])[0]);
        $this->sessao($ana);
        self::assertSame(200, $this->abrir('/gestao/setores')[0]);
        self::assertSame(403, $this->abrir('/gestao/eventos')[0], 'Perdeu eventos.ver.');

        $frases = $this->c->get(AuditConnection::class)->db()->fetchFirstColumn("SELECT descricao FROM registros_auditoria WHERE tipo = 'dominio'");
        self::assertContains('Papel "Portaria" foi alterado. Permissões concedidas: Ver setores. Permissões retiradas: Ver eventos.', $frases);
    }

    public function testPapelDoSistemaOuEmUsoNaoSome(): void
    {
        $portaria = $this->papel('Portaria');
        $ana = $this->pessoa('Ana Souza', [$portaria]);

        self::assertStringContainsString('Ainda há pessoas', $this->enviar('/gestao/papeis/' . $portaria . '/excluir', [])[1]);
        self::assertStringContainsString('faz parte do sistema', $this->enviar('/gestao/papeis/' . $this->papel('Secretaria') . '/excluir', [])[1]);
        self::assertStringContainsString('não muda de nome', $this->enviar('/gestao/papeis/' . $this->papel('Secretaria'), ['nome' => 'Outra', 'permissoes' => []])[1]);

        $this->enviar('/gestao/usuarios/' . $ana, ['nome' => 'Ana Souza', 'email' => 'ana.souza@clube.test']);
        self::assertSame(303, $this->enviar('/gestao/papeis/' . $portaria . '/excluir', [])[0]);
        self::assertNull($this->papeis->porId($portaria));
    }

    // ------------------------------------------------------------------ apoio

    private function subirCom(RelogioDeTeste $relogio): ContainerInterface
    {
        $_SESSION = [];
        $this->c = $this->subir(self::modulos());
        self::assertInstanceOf(\DI\Container::class, $this->c);
        $this->c->set(ClockInterface::class, $relogio);
        // Refeitos para usar o relógio do teste.
        $links = new \Clube\Modules\Identidade\Infrastructure\SqlLinksDeSenha($this->c->get(\Clube\Kernel\Database\Connection::class), $relogio);
        $this->c->set(\Clube\Modules\Identidade\Domain\LinksDeSenha::class, $links);

        return $this->c;
    }

    public function papel(string $nome): int
    {
        foreach ($this->papeis->todos() as $papel) {
            if ($papel->nome === $nome) {
                return (int) $papel->id;
            }
        }
        self::fail("Papel {$nome} não existe.");
    }

    /**
     * @param list<int> $papeis
     */
    public function pessoa(string $nome, array $papeis): int
    {
        return $this->usuarios->salvar(new Usuario(null, $nome, str_replace(' ', '.', strtolower($nome)) . '@clube.test', papeis: $papeis));
    }

    private function sessao(int $usuarioId): void
    {
        $_SESSION = [];
        $this->c->get(SessionAuth::class)->abrir($usuarioId);
    }

    private function link(string $ficha): string
    {
        $corpo = $this->enviar($ficha . '/link', [])[1];
        self::assertSame(1, preg_match('#href="(/senha/[a-f0-9]{64})"#', $corpo, $achado));

        return $achado[1];
    }

    /**
     * @return array{int, string, string}
     */
    private function criarSenha(string $link, string $senha = self::SENHA, ?string $repetida = null): array
    {
        return $this->enviar($link, ['senha_nova' => $senha, 'senha_repetida' => $repetida ?? $senha]);
    }

    /**
     * Quem pode o quê, para provar que uma tentativa não mudou nada.
     */
    private function retrato(): string
    {
        $contas = [];
        foreach ([1, 2, 3, 4] as $id) {
            $contas[] = [$this->usuarios->porId($id), $this->papeis->permissoesDe($id)];
        }

        return serialize([$contas, $this->papeis->todos()]);
    }

    /**
     * @param array<string,mixed> $campos
     * @return array{int, string, string}
     */
    public function enviar(string $endereco, array $campos): array
    {
        return $this->pedir((new ServerRequest('POST', $endereco, ['Sec-Fetch-Site' => 'same-origin']))->withParsedBody($campos));
    }

    /**
     * @return array{int, string, string}
     */
    private function abrir(string $endereco): array
    {
        return $this->pedir(new ServerRequest('GET', $endereco));
    }

    /**
     * @return array{int, string, string} status, corpo e destino
     */
    private function pedir(ServerRequest $request): array
    {
        $resposta = $this->c->get(HttpKernel::class)->handle($request);

        return [$resposta->getStatusCode(), (string) $resposta->getBody(), $resposta->getHeaderLine('Location')];
    }
}
