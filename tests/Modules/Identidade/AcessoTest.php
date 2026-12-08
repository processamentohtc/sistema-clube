<?php

declare(strict_types=1);

namespace Clube\Tests\Modules\Identidade;

use Clube\Kernel\Config\Config;
use Clube\Kernel\Container\ContainerFactory;
use Clube\Kernel\Database\Connection;
use Clube\Kernel\Events\DomainEvent;
use Clube\Kernel\Events\EventDispatcher;
use Clube\Kernel\Http\HttpKernel;
use Clube\Kernel\Module\ModuleManager;
use Clube\Modules\Identidade\Domain\Credenciais;
use Clube\Modules\Identidade\IdentidadeModule;
use Clube\Modules\Identidade\Infrastructure\MeioSenha;
use Clube\Tests\BancoDeTeste;
use Clube\Tests\RelogioDeTeste;
use Nyholm\Psr7\ServerRequest;
use PHPUnit\Framework\TestCase;
use Psr\Clock\ClockInterface;
use Psr\Container\ContainerInterface;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;

/**
 * A entrada pela porta HTTP, com meios reais e fictícios. Os fictícios são ligados só
 * pela configuração: nenhum arquivo do sistema os conhece.
 */
final class AcessoTest extends TestCase
{
    private const int ANA = 1;
    private const int BETO = 2;

    private ContainerInterface $c;
    private RelogioDeTeste $relogio;
    private string $ip = '203.0.113.1';

    /** @var list<string> */
    private array $trilha = [];

    protected function setUp(): void
    {
        $_SESSION = [];
        $this->subir([MeioSenha::class]);
    }

    protected function tearDown(): void
    {
        $_SESSION = [];
    }

    /**
     * @param list<class-string> $meios
     * @param list<string> $papeisComSegundoFator
     */
    private function subir(array $meios, array $papeisComSegundoFator = []): void
    {
        $this->trilha = [];
        $this->c = ContainerFactory::create(new Config([
            'app' => ['name' => 'Clube', 'debug' => false],
            'database' => BancoDeTeste::vazio(),
            'autenticacao' => [
                'meios' => $meios,
                'segundo_fator' => ['papeis' => $papeisComSegundoFator],
                'confirmacao' => ['codigo', 'senha'],
                'tentativas' => ['por_conta' => 3, 'por_endereco' => 6, 'janela_segundos' => 900],
            ],
        ], dirname(__DIR__, 3)));
        $this->relogio = new RelogioDeTeste('2026-12-08 12:00:00');
        self::assertInstanceOf(\DI\Container::class, $this->c);
        $this->c->set(ClockInterface::class, $this->relogio);
        $this->c->set(
            \Clube\Kernel\Auth\LimiteDeTentativas::class,
            new \Clube\Kernel\Auth\SqlLimiteDeTentativas($this->c->get(Connection::class), $this->relogio),
        );
        $telas = $this->c->get(Environment::class)->getLoader();
        self::assertInstanceOf(FilesystemLoader::class, $telas);
        $telas->addPath(__DIR__ . '/telas');

        BancoDeTeste::migrar($this->c->get(Connection::class));
        $db = $this->c->get(Connection::class)->db();
        foreach (['Ana Souza' => 'ana@clube.test', 'Beto Lima' => 'beto@clube.test'] as $nome => $email) {
            $db->insert('usuarios', ['nome' => $nome, 'email' => $email, 'criado_em' => '2026-12-08 12:00:00']);
            $this->c->get(Credenciais::class)
                ->definir((int) $db->lastInsertId(), 'senha', password_hash('certa', PASSWORD_ARGON2ID, ['memory_cost' => 8, 'time_cost' => 1]));
        }
        $db->insert('papeis', ['nome' => 'Diretoria']);
        $db->insert('papel_usuario', ['papel_id' => 1, 'usuario_id' => self::ANA]);

        $this->c->get(EventDispatcher::class)->listen(DomainEvent::class, function (DomainEvent $e): void {
            $this->trilha[] = $e->descricaoAuditoria();
        });
        $this->c->get(ModuleManager::class)->register(IdentidadeModule::class);
    }

    /**
     * @param array<string,string> $dados
     * @return array{status:int, corpo:string, destino:string}
     */
    private function enviar(string $caminho, array $dados): array
    {
        return $this->pedir(
            (new ServerRequest('POST', $caminho, ['Sec-Fetch-Site' => 'same-origin'], null, '1.1', ['REMOTE_ADDR' => $this->ip]))
                ->withParsedBody($dados)
        );
    }

    /**
     * @return array{status:int, corpo:string, destino:string}
     */
    private function abrir(string $caminho): array
    {
        return $this->pedir(new ServerRequest('GET', $caminho, [], null, '1.1', ['REMOTE_ADDR' => $this->ip]));
    }

    /**
     * @return array{status:int, corpo:string, destino:string}
     */
    private function pedir(ServerRequest|\Psr\Http\Message\ServerRequestInterface $request): array
    {
        $resposta = $this->c->get(HttpKernel::class)->handle($request);

        return [
            'status' => $resposta->getStatusCode(),
            'corpo' => (string) $resposta->getBody(),
            'destino' => $resposta->getHeaderLine('Location'),
        ];
    }

    /**
     * @return array{status:int, corpo:string, destino:string}
     */
    private function entrarComSenha(string $senha, string $email = 'ana@clube.test'): array
    {
        return $this->enviar('/entrar', ['meio' => 'senha', 'email' => $email, 'senha' => $senha]);
    }

    private function quemEntrou(): ?int
    {
        $id = $_SESSION['user_id'] ?? null;

        return is_int($id) ? $id : null;
    }

    public function testEntraComSenhaERegistraNaTrilha(): void
    {
        self::assertSame('/associados', $this->entrarComSenha('certa')['destino']);
        self::assertSame(self::ANA, $this->quemEntrou());
        self::assertSame(['Ana Souza entrou no sistema (E-mail e senha).'], $this->trilha);
    }

    public function testRecusaNaoRevelaQuemTemContaNemGuardaOQueFoiDigitado(): void
    {
        $existe = $this->entrarComSenha('errada');
        $naoExiste = $this->entrarComSenha('errada', 'minha-senha-secreta');

        self::assertSame($existe, $naoExiste);
        self::assertStringContainsString('não conferem', $existe['corpo']);
        self::assertNull($this->quemEntrou());
        self::assertSame([
            'Tentativa de entrar na conta de Ana Souza foi recusada (E-mail e senha).',
            'Tentativa de entrar em uma conta não reconhecida foi recusada (E-mail e senha).',
        ], $this->trilha);
    }

    public function testExcessoBloqueiaMesmoComASenhaCertaEDepoisLibera(): void
    {
        for ($i = 0; $i < 3; $i++) {
            self::assertSame(200, $this->entrarComSenha('errada')['status']);
        }
        $bloqueada = $this->entrarComSenha('certa');
        self::assertSame(429, $bloqueada['status']);
        self::assertStringContainsString('aguarde 15 minutos', $bloqueada['corpo']);

        // Insistir durante o bloqueio não o prolonga.
        $this->relogio->avancar(600);
        self::assertStringContainsString('aguarde 5 minutos', $this->entrarComSenha('errada', 'ANA@clube.test')['corpo']);

        $this->relogio->avancar(300);
        self::assertSame(302, $this->entrarComSenha('certa')['status']);
    }

    public function testEstranhoNaoBloqueiaAContaDeOutraPessoa(): void
    {
        $this->ip = '198.51.100.66';
        for ($i = 0; $i < 4; $i++) {
            $ultima = $this->entrarComSenha('errada');
        }
        self::assertSame(429, $ultima['status']);

        $this->ip = '203.0.113.1';
        self::assertSame(302, $this->entrarComSenha('certa')['status']);
    }

    public function testVariasContasDaMesmaRedeTambemTemLimite(): void
    {
        for ($i = 0; $i < 6; $i++) {
            self::assertSame(200, $this->entrarComSenha('errada', "pessoa{$i}@clube.test")['status']);
        }

        self::assertSame(429, $this->entrarComSenha('errada', 'outra@clube.test')['status']);
    }

    public function testQuemAcertaNaoGastaOLimiteDaRede(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $_SESSION = [];
            self::assertSame(302, $this->entrarComSenha('certa')['status']);
        }
    }

    public function testCamposVaziosOuGigantesNaoContamTentativa(): void
    {
        foreach (['', str_repeat('x', 5000)] as $senha) {
            self::assertSame(200, $this->entrarComSenha($senha)['status']);
        }

        self::assertSame(0, (int) $this->c->get(Connection::class)->db()->fetchOne('SELECT COUNT(*) FROM tentativas'));
    }

    public function testContaDesativadaNaoEntraNemContinuaDentro(): void
    {
        $this->entrarComSenha('certa');
        self::assertSame(200, $this->abrir('/conta')['status']);

        $this->c->get(Connection::class)->db()->executeStatement('UPDATE usuarios SET ativo = FALSE WHERE id = ?', [self::ANA]);
        self::assertSame(401, $this->abrir('/conta')['status']);
        $_SESSION = [];
        self::assertSame(200, $this->entrarComSenha('certa')['status']);
        self::assertNull($this->quemEntrou());
    }

    /**
     * O critério da fase E4: um meio novo funciona só com o registro na configuração.
     */
    public function testMeioNovoEmDuasEtapasEntraSoPelaConfiguracao(): void
    {
        $this->subir([MeioSenha::class, MeioCracha::class]);
        $this->c->get(Credenciais::class)->definir(self::BETO, 'cracha', 'segredo do beto');
        self::assertStringContainsString('Crachá', $this->abrir('/entrar')['corpo']);

        $passo = $this->enviar('/entrar', ['meio' => 'cracha', 'numero' => (string) self::BETO]);
        self::assertSame('/entrar/continuar', $passo['destino']);
        self::assertNull($this->quemEntrou(), 'A primeira etapa não dá acesso.');
        self::assertSame(401, $this->abrir('/conta')['status']);

        self::assertSame(1, preg_match('/data-desafio="(\w+)"/', $this->abrir('/entrar/continuar')['corpo'], $m));
        $fim = $this->enviar('/entrar/continuar', [
            'meio' => 'cracha',
            'resposta' => MeioCracha::assinar((string) ($m[1] ?? ''), 'segredo do beto'),
        ]);

        self::assertSame(302, $fim['status']);
        self::assertSame(self::BETO, $this->quemEntrou());
        self::assertSame(['Beto Lima entrou no sistema (Crachá).'], $this->trilha);
        self::assertSame(0, (int) $this->c->get(Connection::class)->db()->fetchOne('SELECT COUNT(*) FROM tentativas'));
    }

    public function testEtapaVenceENaoPodeSerConcluidaPorOutroMeio(): void
    {
        $this->subir([MeioSenha::class, MeioCracha::class]);
        $this->c->get(Credenciais::class)->definir(self::BETO, 'cracha', 'segredo do beto');

        $this->enviar('/entrar', ['meio' => 'cracha', 'numero' => (string) self::BETO]);
        $this->enviar('/entrar/continuar', ['meio' => 'senha', 'email' => 'ana@clube.test', 'senha' => 'certa']);
        self::assertNull($this->quemEntrou());

        $this->enviar('/entrar', ['meio' => 'cracha', 'numero' => (string) self::BETO]);
        $this->relogio->avancar(301);
        self::assertSame('/entrar', $this->abrir('/entrar/continuar')['destino']);
        self::assertStringContainsString('Comece de novo', $this->enviar('/entrar/continuar', ['meio' => 'cracha', 'resposta' => 'x'])['corpo']);
    }

    public function testPapelQueExigeSegundoFator(): void
    {
        $this->subir([MeioSenha::class, MeioCodigo::class], ['Diretoria']);
        $this->c->get(Credenciais::class)->definir(self::ANA, 'codigo', '123456');
        self::assertStringNotContainsString('name="codigo"', $this->abrir('/entrar')['corpo'], 'Sozinho, o código não identifica ninguém.');

        self::assertSame('/entrar/continuar', $this->entrarComSenha('certa')['destino']);
        self::assertNull($this->quemEntrou());
        self::assertSame(401, $this->abrir('/conta')['status']);
        self::assertStringContainsString('Falta só uma confirmação', $this->abrir('/entrar/continuar')['corpo']);

        // Repetir o mesmo fator não vale como segundo.
        self::assertSame(200, $this->enviar('/entrar/continuar', ['meio' => 'senha', 'senha' => 'certa'])['status']);
        self::assertNull($this->quemEntrou());

        self::assertSame(200, $this->enviar('/entrar/continuar', ['meio' => 'codigo', 'codigo' => '000000'])['status']);
        self::assertSame(302, $this->enviar('/entrar/continuar', ['meio' => 'codigo', 'codigo' => '123456'])['status']);
        self::assertSame(self::ANA, $this->quemEntrou());
        self::assertSame('Ana Souza entrou no sistema (E-mail e senha + Código).', end($this->trilha));

        // Quem não tem o papel entra direto.
        $_SESSION = [];
        self::assertSame('/associados', $this->entrarComSenha('certa', 'beto@clube.test')['destino']);
    }

    public function testTrocarDeRedeNaoRendeMaisTentativasNoSegundoFator(): void
    {
        $this->subir([MeioSenha::class, MeioCodigo::class], ['Diretoria']);
        $this->c->get(Credenciais::class)->definir(self::ANA, 'codigo', '123456');
        $this->entrarComSenha('certa');

        for ($i = 1; $i <= 3; $i++) {
            $this->ip = "198.51.100.{$i}";
            self::assertSame(200, $this->enviar('/entrar/continuar', ['meio' => 'codigo', 'codigo' => '000000'])['status']);
        }
        $this->ip = '198.51.100.99';
        self::assertSame(429, $this->enviar('/entrar/continuar', ['meio' => 'codigo', 'codigo' => '123456'])['status']);
        self::assertNull($this->quemEntrou());
    }

    public function testPapelExigeSegundoFatorQueAPessoaNaoTem(): void
    {
        $this->subir([MeioSenha::class, MeioCodigo::class], ['Diretoria']);

        self::assertStringContainsString('ainda não foi cadastrada', $this->entrarComSenha('certa')['corpo']);
        self::assertNull($this->quemEntrou());
    }

    public function testTrocaDeSenhaConfirmaAIdentidadeEEncerraOutrosAparelhos(): void
    {
        $this->entrarComSenha('certa');
        $outroAparelho = $_SESSION;
        $trocar = fn (string $atual, string $nova, ?string $repetida = null): string => $this->enviar('/conta/senha', [
            'senha' => $atual,
            'senha_nova' => $nova,
            'senha_repetida' => $repetida ?? $nova,
        ])['corpo'];

        self::assertStringContainsString('A senha atual não confere', $trocar('errada', 'saque e voleio'));
        self::assertStringContainsString('pelo menos 10 caracteres', $trocar('certa', 'curta'));
        self::assertStringContainsString('fácil de adivinhar', $trocar('certa', 'Senha 12345'));
        self::assertStringContainsString('não são iguais', $trocar('certa', 'saque e voleio', 'saque e smash'));
        self::assertStringContainsString('Senha trocada', $trocar('certa', 'saque e voleio'));
        self::assertContains('Ana Souza confirmou a própria identidade para trocar a senha (E-mail e senha).', $this->trilha);
        self::assertContains('Ana Souza trocou a própria senha. As sessões abertas em outros aparelhos foram encerradas.', $this->trilha);

        self::assertSame(200, $this->abrir('/conta')['status'], 'Este aparelho continua.');
        $_SESSION = $outroAparelho;
        self::assertSame(401, $this->abrir('/conta')['status'], 'O outro precisa entrar de novo.');

        $_SESSION = [];
        self::assertSame(200, $this->entrarComSenha('certa')['status']);
        self::assertSame(302, $this->entrarComSenha('saque e voleio')['status']);
    }

    public function testConfirmacaoUsaOMeioPreferidoDaPessoa(): void
    {
        $this->subir([MeioSenha::class, MeioCodigo::class]);
        $this->c->get(Credenciais::class)->definir(self::ANA, 'codigo', '123456');
        $this->entrarComSenha('certa');

        self::assertStringContainsString('name="codigo"', $this->abrir('/conta')['corpo']);
        self::assertStringContainsString('Senha trocada', $this->enviar('/conta/senha', [
            'codigo' => '123456',
            'senha_nova' => 'saque e voleio',
            'senha_repetida' => 'saque e voleio',
        ])['corpo']);
    }
}
