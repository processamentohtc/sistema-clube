<?php

declare(strict_types=1);

namespace Clube\Tests\Kernel;

use Clube\Kernel\Ambiente\ConferenciaDoAmbiente;
use Clube\Kernel\Ambiente\TarefaDeConferirAmbiente;
use Clube\Kernel\Audit\AuditStore;
use Clube\Kernel\Backup\Backup;
use Clube\Kernel\Config\Config;
use Clube\Kernel\Container\ContainerFactory;
use Clube\Kernel\Database\Connection;
use Clube\Kernel\Module\ModuleManager;
use Clube\Kernel\Rbac\PermissoesDosModulos;
use Clube\Kernel\Tarefas\NaoAdiantaRepetir;
use Clube\Kernel\Tarefas\Trabalhador;
use Clube\Modules\Identidade\Domain\Usuario;
use Clube\Modules\Identidade\Domain\UsuarioRepository;
use Clube\Tests\BancoDeTeste;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;

/**
 * Parte de uma instalação certa e estraga uma coisa de cada vez.
 */
#[RequiresPhpExtension('sodium')]
#[RequiresPhpExtension('openssl')]
final class ConferenciaDoAmbienteTest extends TestCase
{
    private string $pasta;

    protected function setUp(): void
    {
        $this->pasta = sys_get_temp_dir() . '/clube-ambiente-' . bin2hex(random_bytes(4));
    }

    protected function tearDown(): void
    {
        array_map(unlink(...), glob($this->pasta . '/*') ?: []);
        @rmdir($this->pasta);
        gc_collect_cycles(); // fecha a conexão: no Windows, arquivo aberto não se apaga
        @unlink($this->pasta . '-trilha.sqlite');
    }

    public function testInstalacaoCertaPassa(): void
    {
        $c = $this->instalar([]);

        self::assertSame([], $c->get(ConferenciaDoAmbiente::class)->erros());
        $c->get(TarefaDeConferirAmbiente::class)->executar([]);
    }

    /**
     * @param array<string,mixed> $config
     */
    #[DataProvider('erros')]
    public function testCadaErroEAcusado(array $config, string $esperado, ?\Closure $estragar = null): void
    {
        $c = $this->instalar($config);
        if ($estragar !== null) {
            $estragar($c);
        }

        self::assertStringContainsString($esperado, implode("\n", $c->get(ConferenciaDoAmbiente::class)->erros()));
        $this->expectException(NaoAdiantaRepetir::class);
        $c->get(TarefaDeConferirAmbiente::class)->executar([]);
    }

    /**
     * @return iterable<string, array{0:array<string,mixed>, 1:string, 2?:\Closure}>
     */
    public static function erros(): iterable
    {
        yield 'ambiente de desenvolvimento' => [['app' => ['env' => 'local']], 'APP_ENV'];
        yield 'sem endereço' => [['app' => ['url' => '']], 'APP_URL está vazio'];
        yield 'sem https' => [['app' => ['url' => 'http://clube.teste']], 'precisa começar com https'];
        yield 'rede escrita errado' => [['app' => ['rede_interna' => '192.168']], 'APP_REDE_INTERNA'];
        yield 'sem backup' => [['backup' => ['chave' => '']], 'Não há backup automático'];
        yield 'pagamento de mentira' => [['pagamentos' => ['provedor' => 'simulado']], 'PAGAMENTO_PROVEDOR'];
        yield 'mensalidades de mentira' => [['legado' => ['fonte' => 'simulada']], 'LEGADO_FONTE'];
        yield 'tarefas paradas' => [[], 'não estão rodando', static fn (ContainerInterface $c) => $c->get(Connection::class)->db()->executeStatement("UPDATE rotinas SET ultima_em = '2020-01-01 00:00:00'")];
        yield 'banco desatualizado' => [[], 'desatualizado', static fn (ContainerInterface $c) => $c->get(Connection::class)->db()->executeStatement("DELETE FROM migrations WHERE arquivo LIKE '%mensalidades%'")];
        yield 'sem administrador' => [[], 'Não há administrador', static fn (ContainerInterface $c) => $c->get(Connection::class)->db()->executeStatement('UPDATE usuarios SET is_admin = FALSE')];
        yield 'conta de demonstração' => [[], 'contas de demonstração', static fn (ContainerInterface $c) => $c->get(UsuarioRepository::class)->salvar(new Usuario(null, 'Administrador Demo', 'admin@clube.test', administrador: true))];
    }

    public function testBackupAntigoEAcusado(): void
    {
        $c = $this->instalar([]);
        $arquivo = (glob($this->pasta . '/*.backup') ?: [''])[0];
        rename($arquivo, $this->pasta . '/clube-20200101-030000.backup');

        self::assertStringContainsString('nenhum recente', implode("\n", $c->get(ConferenciaDoAmbiente::class)->erros()));
    }

    public function testAuditoriaNoMesmoBancoEAcusada(): void
    {
        $banco = BancoDeTeste::vazio();
        $erros = $this->container(['database' => $banco, 'auditoria' => $banco])->get(ConferenciaDoAmbiente::class)->erros();

        self::assertStringContainsString('mesmo banco', implode("\n", $erros));
    }

    public function testSemBancoAindaDizOResto(): void
    {
        $erros = implode("\n", $this->container(['database' => ['dsn' => 'invalido:x'], 'app' => ['env' => 'local']])->get(ConferenciaDoAmbiente::class)->erros());

        self::assertStringContainsString('não pôde ser feita', $erros);
        self::assertStringContainsString('APP_ENV', $erros);
    }

    /**
     * @param array<string,mixed> $config
     */
    private function instalar(array $config): ContainerInterface
    {
        $c = $this->container($config);
        BancoDeTeste::migrar($c->get(Connection::class));
        $c->get(PermissoesDosModulos::class)->sincronizar();
        $c->get(AuditStore::class)->garantirEsquema();
        $c->get(UsuarioRepository::class)->salvar(new Usuario(null, 'Maria Diretora', 'maria@exemplo.com', administrador: true));
        $c->get(Trabalhador::class)->rodar();
        if (($config['backup']['chave'] ?? null) !== '') {
            $c->get(Backup::class)->fazer($this->pasta);
        }

        return $c;
    }

    /**
     * @param array<string,mixed> $config
     */
    private function container(array $config): ContainerInterface
    {
        $raiz = dirname(__DIR__, 2);
        $c = ContainerFactory::create(new Config(array_replace_recursive([
            'app' => ['name' => 'Clube', 'env' => 'production', 'debug' => false, 'url' => 'https://clube.teste', 'rede_interna' => ''],
            'database' => isset($config['database']) ? [] : BancoDeTeste::vazio(),
            'auditoria' => isset($config['auditoria']) ? [] : ['dsn' => 'sqlite:' . $this->pasta . '-trilha.sqlite', 'user' => '', 'pass' => ''],
            'backup' => ['chave' => str_repeat('a1', 32), 'pasta' => $this->pasta],
            'correio' => ['dsn' => 'smtp://servidor:587', 'remetente' => 'sistema@clube.teste'],
        ], $config), $raiz));
        foreach (require $raiz . '/config/modulos.php' as $modulo) {
            $c->get(ModuleManager::class)->register($modulo);
        }

        return $c;
    }
}
