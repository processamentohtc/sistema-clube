<?php

declare(strict_types=1);

namespace Clube\Tests\Kernel;

use Clube\Kernel\Audit\AccessOccurred;
use Clube\Kernel\Audit\AuditConnection;
use Clube\Kernel\Audit\AuditContext;
use Clube\Kernel\Audit\AuditLogger;
use Clube\Kernel\Audit\AuditStore;
use Clube\Kernel\Audit\UserAgentParser;
use Clube\Kernel\Config\Config;
use Clube\Kernel\Support\Relogio;
use Clube\Modules\Associados\Domain\AssociadoExcluido;
use Clube\Tests\BancoDeTeste;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;

final class AuditStoreTest extends TestCase
{
    private AuditConnection $connection;
    private AuditContext $contexto;
    private AuditStore $store;

    private const UA_WINDOWS_CHROME =
        'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/123.0.0.0 Safari/537.36';

    protected function setUp(): void
    {
        $config = new Config(['auditoria' => BancoDeTeste::vazio()], __DIR__);
        $this->connection = new AuditConnection($config);
        $this->contexto = new AuditContext();
        $this->store = new AuditStore(
            $this->connection,
            $this->contexto,
            new UserAgentParser(),
            new AuditLogger(new NullLogger()),
            new Relogio(),
        );
    }

    /**
     * @return array<string,mixed>
     */
    private function ultimoRegistro(): array
    {
        $linha = $this->connection->db()->fetchAssociative('SELECT * FROM registros_auditoria ORDER BY id DESC LIMIT 1');
        self::assertIsArray($linha);

        return $linha;
    }

    public function testGravaEventoDeDominioComContextoECamposInterpretados(): void
    {
        $this->contexto->definir('Ana (Secretaria)', 5, '203.0.113.9', self::UA_WINDOWS_CHROME);

        $this->store->registrarEventoDeDominio(new AssociadoExcluido(1, 'Carlos Andrade', '***.982.247-**', 'Pediu desligamento.'));

        $r = $this->ultimoRegistro();
        self::assertSame('dominio', $r['tipo']);
        self::assertSame('Ana (Secretaria)', $r['usuario']);
        self::assertSame('Associados', $r['modulo']);
        self::assertSame('Excluiu', $r['operacao']);
        self::assertSame(['Associado', '1', 'Carlos Andrade'], [$r['registro_tipo'], (string) $r['registro_id'], $r['registro_nome']]);
        self::assertSame('Pediu desligamento.', $r['justificativa']);
        self::assertTrue((bool) $r['sensivel']);
        self::assertSame('Windows 10/11', $r['sistema_operacional']);
        self::assertSame('Chrome 123', $r['navegador']);
        self::assertSame('Desktop', $r['dispositivo']);
        self::assertSame('203.0.113.9', $r['ip']);
        self::assertStringContainsString('excluído', $r['descricao']);
    }

    public function testGravaAcessoComModuloEOperacaoLegiveis(): void
    {
        $this->store->registrarAcesso(new AccessOccurred(
            metodo: 'POST',
            caminho: '/associados/7/excluir',
            status: 302,
            usuario: 'Administrador',
            ip: '127.0.0.1',
            navegador: self::UA_WINDOWS_CHROME,
            usuarioId: 1,
            modulo: 'Associados',
            operacao: 'Exclusão',
            frase: 'Excluiu um associado.',
        ));

        $r = $this->ultimoRegistro();
        self::assertSame('acesso', $r['tipo']);
        self::assertSame('Associados', $r['modulo']);
        self::assertSame('Exclusão', $r['operacao']);
        self::assertSame('Excluiu um associado.', $r['descricao']);
    }

    public function testAcessoNegadoViraTentativa(): void
    {
        $this->store->registrarAcesso(new AccessOccurred(
            metodo: 'GET',
            caminho: '/associados',
            status: 403,
            usuario: 'Carlos Andrade',
            ip: '127.0.0.1',
            navegador: self::UA_WINDOWS_CHROME,
        ));

        $r = $this->ultimoRegistro();
        self::assertStringContainsString('acesso negado', $r['descricao']);
    }

    public function testEsquemaEhCriadoSobDemanda(): void
    {
        // Sem db:migrate: o primeiro registro já cria a tabela (auditoria obrigatória).
        $this->store->registrarAcesso(new AccessOccurred('GET', '/', 401, 'anônimo', '127.0.0.1', self::UA_WINDOWS_CHROME));

        $total = (int) $this->connection->db()->fetchOne('SELECT COUNT(*) FROM registros_auditoria');
        self::assertSame(1, $total);
    }
}
