<?php

declare(strict_types=1);

namespace Clube\Tests\Modules\Auditoria;

use Clube\Kernel\Audit\AuditConnection;
use Clube\Kernel\Audit\AuditSubscriber;
use Clube\Kernel\Events\EventDispatcher;
use Clube\Kernel\Http\HttpKernel;
use Clube\Tests\Arquitetura\SistemaCompletoTestCase;
use Nyholm\Psr7\ServerRequest;
use PHPUnit\Framework\Attributes\TestWith;
use Psr\Container\ContainerInterface;

/**
 * O que a diretoria vê da trilha, e o que entra nela.
 */
final class AuditoriaTest extends SistemaCompletoTestCase
{
    private const array CARLOS = [
        'nome' => 'Carlos Andrade', 'cpf' => '529.982.247-25', 'email' => 'carlos@exemplo.com', 'categoria_id' => '1', 'situacao' => 'ativo',
    ];

    private ContainerInterface $c;

    protected function setUp(): void
    {
        parent::setUp();
        $this->c = $this->subir(self::modulos());
        $this->c->get(AuditSubscriber::class)->subscribe($this->c->get(EventDispatcher::class));
        $this->agirComo($this->c, 'admin@clube.test');
    }

    public function testMostraOAntesEODepoisEOHistoricoDoRegistro(): void
    {
        $this->enviar('/associados/1', ['telefone' => '(17) 99999-0000', 'categoria_id' => '2'] + self::CARLOS);
        $registro = $this->ultimo("registro_tipo = 'Associado'");

        $corpo = $this->abrir('/auditoria/' . $registro['id']);
        self::assertStringContainsString('teve o cadastro alterado', $corpo);
        self::assertMatchesRegularExpression('/Telefone.*vazio.*99999.*Categoria.*Titular.*Familiar/s', $corpo);
        self::assertStringContainsString('href="/associados/1"', $corpo);

        $this->enviar('/gestao/setores/1', ['nome' => 'Atendimento']);
        $historico = $this->abrir('/auditoria', ['tipo' => 'Associado', 'registro' => '1']);
        self::assertStringContainsString('Carlos Andrade', $historico);
        self::assertStringNotContainsString('Atendimento', $historico);
        self::assertStringContainsString('registro=1', $this->abrir('/associados/1'), 'A ficha leva ao histórico.');
    }

    public function testSalvarSemMudarNadaNaoViraAlteracao(): void
    {
        $this->enviar('/associados/1', self::CARLOS);
        $this->enviar('/gestao/setores/1', ['nome' => 'Secretaria']);

        self::assertSame([], $this->frases("tipo = 'dominio'"));
    }

    /**
     * Nem o CPF completo nem nada que abra uma porta.
     */
    public function testDadoSecretoNuncaEntraNaTrilha(): void
    {
        $this->enviar('/associados', ['nome' => 'Lia Prado', 'cpf' => '168.995.350-09', 'consentimento' => '1'] + self::CARLOS);
        $this->enviar('/associados/1', ['nome' => 'Carlos A. Andrade'] + self::CARLOS);
        $this->enviar('/associados/1/excluir', ['justificativa' => 'Pediu desligamento por carta.']);
        $this->enviar('/conta/senha', ['senha' => 'admin123', 'senha_nova' => 'saque e voleio', 'senha_repetida' => 'saque e voleio']);
        $_SESSION = [];
        $this->enviar('/entrar', ['meio' => 'senha', 'email' => 'saque e voleio', 'senha' => 'outra tentativa']);

        $trilha = serialize($this->db()->fetchAllAssociative('SELECT * FROM registros_auditoria'));
        self::assertStringContainsString('***.982.247-**', $trilha);
        foreach (['52998224725', '529.982.247-25', '16899535009', '168.995.350-09', 'admin123', 'saque e voleio', 'outra tentativa', 'argon2id'] as $segredo) {
            self::assertStringNotContainsString($segredo, $trilha);
        }
    }

    public function testAbrirUmaTelaComumNaoEntraMasDadoPessoalERecusaSim(): void
    {
        $this->abrir('/gestao/eventos');
        $this->abrir('/gestao/setores');
        $this->abrir('/associados/novo');
        self::assertSame([], $this->frases());

        $this->abrir('/associados');
        $this->abrir('/associados/1');
        $this->agirComo($this->c, 'carlos@clube.test');
        $this->abrir('/portal');
        $this->abrir('/portal/meus-dados');
        $this->abrir('/associados/1');
        self::assertSame([
            'Consultou a lista de associados.',
            'Consultou a ficha de um associado (nº 1).',
            'Tentou: consultou a ficha de um associado (nº 1). (acesso negado, status 403)',
        ], $this->frases());
    }

    public function testHistoricoMostraQuemAbriuAFicha(): void
    {
        $this->enviar('/associados/1', ['telefone' => '(17) 99999-0000'] + self::CARLOS);
        $this->abrir('/associados/1');

        $historico = $this->abrir('/auditoria', ['tipo' => 'Associado', 'registro' => '1']);
        self::assertStringContainsString('Consultou a ficha de um associado (Carlos Andrade).', $historico);
        self::assertStringContainsString('href="/associados/1"', $this->abrir('/auditoria/' . $this->ultimo("tipo = 'acesso' AND registro_tipo = 'Associado'")['id']));
    }

    public function testUmEnvioViraUmRegistroSo(): void
    {
        $this->enviar('/gestao/setores', ['nome' => 'Piscina']);
        $this->enviar('/gestao/setores', ['nome' => 'Piscina']); // recusado: já existe

        self::assertSame(['Setor "Piscina" foi cadastrado.', 'Enviou o cadastro de um setor.'], $this->frases());
    }

    public function testFiltraPorPalavraPeriodoModuloEImportancia(): void
    {
        $this->enviar('/gestao/setores', ['nome' => 'Manutenção Geral']);
        $this->enviar('/gestao/setores/2/excluir', []);
        $this->db()->executeStatement("UPDATE registros_auditoria SET ocorrido_em = '2026-01-15T12:00:00+00:00' WHERE descricao LIKE '%Manutenção Geral%'");

        $tudo = ['de' => '2020-01-01'];
        self::assertStringNotContainsString('Manutenção Geral', $this->abrir('/auditoria'), 'Ao abrir, só os últimos 30 dias.');
        self::assertStringContainsString('Manutenção Geral', $this->abrir('/auditoria', ['busca' => 'manutencao'] + $tudo));
        self::assertStringNotContainsString('Portaria', $this->abrir('/auditoria', ['busca' => 'manutencao'] + $tudo));
        self::assertStringContainsString('Manutenção Geral', $this->abrir('/auditoria', ['de' => '2026-01-15', 'ate' => '2026-01-15']), 'O último dia conta inteiro.');
        self::assertStringNotContainsString('Manutenção Geral', $this->abrir('/auditoria', ['de' => '2026-01-16', 'ate' => '2026-02-01']));
        $sensivel = $this->abrir('/auditoria', ['sensivel' => '1'] + $tudo);
        self::assertStringContainsString('Portaria', $sensivel);
        self::assertStringNotContainsString('Manutenção Geral', $sensivel);
        self::assertStringContainsString('Nada encontrado', $this->abrir('/auditoria', ['modulo' => 'Pagamentos'] + $tudo));
    }

    public function testExportarTambemFicaNaTrilha(): void
    {
        $this->enviar('/gestao/setores', ['nome' => '=1+1']);
        $planilha = $this->abrir('/auditoria/planilha', ['busca' => '=1+1']);
        self::assertStringContainsString('"Antes e depois"', $planilha);
        self::assertStringContainsString('Setor ""=1+1"" foi cadastrado.', $planilha);
        self::assertStringContainsString('Relatório da auditoria', $this->abrir('/auditoria/relatorio'));

        $exportacoes = $this->frases("operacao = 'Exportou'");
        self::assertCount(2, $exportacoes);
        self::assertStringContainsString('Auditoria exportada em planilha: 1 registros', $exportacoes[0]);
    }

    #[TestWith(['/associados/1/excluir', 'Associado Carlos Andrade'])]
    #[TestWith(['/gestao/eventos/1/excluir', 'Evento "Torneio de Verão" foi excluído.'])]
    #[TestWith(['/gestao/eventos/1/cancelar', 'Evento "Torneio de Verão" foi cancelado.'])]
    public function testSemMotivoNaoAcontece(string $endereco, string $frase): void
    {
        self::assertStringContainsString('Motivo', $this->abrir($endereco));
        self::assertSame(200, $this->enviar($endereco, []));
        self::assertSame(200, $this->enviar($endereco, ['justificativa' => 'ok']));
        self::assertSame([], $this->frases("tipo = 'dominio'"));

        self::assertSame(302, $this->enviar($endereco, ['justificativa' => 'Decisão da diretoria em reunião.']));
        $registro = $this->ultimo('sensivel = TRUE AND justificativa LIKE \'Decisão%\'');
        self::assertStringContainsString($frase, (string) $registro['descricao']);
    }

    public function testEventoNaoSeCancelaPelaEdicao(): void
    {
        $campos = ['titulo' => 'Torneio de Verão', 'inicio_em' => '2099-03-10T09:00', 'situacao' => 'cancelado'];

        self::assertSame(200, $this->enviar('/gestao/eventos/1', $campos));
        self::assertStringNotContainsString('>Cancelado<', $this->abrir('/gestao/eventos/1/editar'));
    }

    public function testSoQuemPodeVeAAuditoria(): void
    {
        $this->agirComo($this->c, 'carlos@clube.test');
        foreach (['/auditoria', '/auditoria/1', '/auditoria/planilha', '/auditoria/relatorio'] as $endereco) {
            self::assertSame(403, $this->c->get(HttpKernel::class)->handle(new ServerRequest('GET', $endereco))->getStatusCode());
        }
    }

    /**
     * @param array<string,string> $filtro
     */
    private function abrir(string $endereco, array $filtro = []): string
    {
        return (string) $this->c->get(HttpKernel::class)->handle((new ServerRequest('GET', $endereco))->withQueryParams($filtro))->getBody();
    }

    /**
     * @param array<string,mixed> $campos
     */
    private function enviar(string $endereco, array $campos): int
    {
        return $this->c->get(HttpKernel::class)->handle(
            (new ServerRequest('POST', $endereco, ['Sec-Fetch-Site' => 'same-origin']))->withParsedBody($campos)
        )->getStatusCode();
    }

    /**
     * @return list<string>
     */
    private function frases(string $onde = '1 = 1'): array
    {
        if (!$this->db()->createSchemaManager()->tableExists('registros_auditoria')) {
            return [];
        }

        return array_map('strval', $this->db()->fetchFirstColumn('SELECT descricao FROM registros_auditoria WHERE ' . $onde . ' ORDER BY id'));
    }

    /**
     * @return array<string,mixed>
     */
    private function ultimo(string $onde): array
    {
        $linha = $this->db()->fetchAssociative('SELECT * FROM registros_auditoria WHERE ' . $onde . ' ORDER BY id DESC LIMIT 1');
        self::assertIsArray($linha);

        return $linha;
    }

    private function db(): \Doctrine\DBAL\Connection
    {
        return $this->c->get(AuditConnection::class)->db();
    }
}
