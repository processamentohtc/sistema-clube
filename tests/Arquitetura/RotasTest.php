<?php

declare(strict_types=1);

namespace Clube\Tests\Arquitetura;

use Clube\Kernel\Config\Config;
use Clube\Kernel\Container\ContainerFactory;
use Clube\Kernel\Database\Connection;
use Clube\Kernel\Database\Migrator;
use Clube\Kernel\Database\Seeder;
use Clube\Kernel\Http\HttpKernel;
use Clube\Kernel\Http\RouteCollector;
use Clube\Kernel\Module\ModuleManager;
use Clube\Modules\Eventos\Domain\EventoRepository;
use Clube\Modules\Inscricoes\Domain\DadosConvidado;
use Clube\Modules\Inscricoes\Domain\Inscricao;
use Clube\Modules\Inscricoes\Domain\InscricaoRepository;
use Clube\Modules\Inscricoes\Domain\SituacaoInscricao;
use Clube\Modules\Pagamentos\Domain\Pagamento;
use Clube\Modules\Pagamentos\Domain\PagamentoRepository;
use Clube\Shared\Dinheiro;
use Nyholm\Psr7\ServerRequest;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;

/**
 * Percorre TODAS as rotas registradas, com banco em memória e dados do seed.
 * Uma rota nova entra aqui sozinha.
 */
final class RotasTest extends TestCase
{
    private const string TOKEN_CONVITE = 'cvt_00000000000000000000000000000001';
    private const string CODIGO_INSCRICAO = 'ins_00000000000000000000000000000001';

    /** Rotas de máquina, que se protegem por outro meio (ADR 0005). Acrescentar exige justificar lá. */
    private const array ORIGEM_EXTERNA = ['POST /pagamentos/aviso'];

    /** Banco já migrado e semeado uma vez; cada teste usa uma cópia (as senhas do seed são lentas de propósito). */
    private static string $modelo = '';

    private string $referencia = '';
    private string $banco = '';

    public static function setUpBeforeClass(): void
    {
        self::$modelo = (string) tempnam(sys_get_temp_dir(), 'clube');
        $container = ContainerFactory::create(self::configuracao(self::$modelo));
        (new Migrator($container->get(Connection::class), CodigoFonte::raiz() . '/database/migrations'))->run();
        $container->get(Seeder::class)->run();
    }

    public static function tearDownAfterClass(): void
    {
        gc_collect_cycles(); // fecha a conexão: o Windows não apaga arquivo aberto
        unlink(self::$modelo);
    }

    protected function setUp(): void
    {
        $_SESSION = [];
    }

    protected function tearDown(): void
    {
        $_SESSION = [];
        gc_collect_cycles();
        unlink($this->banco);
    }

    public function testRotaInternaSempreExigePermissaoCadastrada(): void
    {
        $container = $this->subir($this->modulos());
        $cadastradas = $container->get(Connection::class)->pdo()
            ->query('SELECT nome FROM permissoes')->fetchAll(\PDO::FETCH_COLUMN);

        $problemas = [];
        foreach ($container->get(RouteCollector::class)->all() as $rota) {
            $opts = $rota['opts'];
            if (($opts['public'] ?? false) === true || ($opts['area'] ?? '') === 'portal') {
                continue;
            }
            if (!in_array($opts['permission'] ?? null, $cadastradas, true)) {
                $problemas[] = $rota['method'] . ' ' . $rota['path'];
            }
        }

        self::assertSame([], $problemas, "Declare ['permission' => 'modulo.acao'] e cadastre-a no Seeder.");
    }

    public function testDispensaDaVerificacaoDeOrigemEUmaListaFechada(): void
    {
        $dispensadas = [];
        foreach ($this->subir($this->modulos())->get(RouteCollector::class)->all() as $rota) {
            if (($rota['opts']['origem_externa'] ?? false) === true) {
                $dispensadas[] = $rota['method'] . ' ' . $rota['path'];
            }
        }

        self::assertSame(self::ORIGEM_EXTERNA, $dispensadas, 'Ver ADR 0005 antes de dispensar a verificação de origem.');
    }

    public function testAbrirUmaTelaNuncaFalhaNemAlteraDados(): void
    {
        $container = $this->subir($this->modulos());
        $pdo = $container->get(Connection::class)->pdo();

        $problemas = [];
        $abertas = 0;
        foreach ($this->visitar($container, static fn (): int => (int) $pdo->query('SELECT total_changes()')->fetchColumn()) as $visita) {
            if ($visita['status'] >= 500) {
                $problemas[] = "{$visita['rota']} falhou (status {$visita['status']})";
            }
            if ($visita['alterou']) {
                $problemas[] = "{$visita['rota']} alterou dados em um GET";
            }
            $abertas += $visita['status'] === 200 ? 1 : 0;
        }

        self::assertSame([], $problemas, 'GET só lê: a proteção contra CSRF não age nele (ADR 0005).');
        self::assertGreaterThan(20, $abertas, 'O percurso deveria abrir de fato as telas, não só receber recusas.');
    }

    /**
     * @param class-string $desligado
     */
    #[DataProvider('cadaModulo')]
    public function testDesligarUmModuloNaoQuebraOsOutros(string $desligado): void
    {
        $container = $this->subir(array_values(array_diff($this->modulos(), [$desligado])));

        $falhas = [];
        foreach ($this->visitar($container) as $visita) {
            if ($visita['status'] >= 500) {
                $falhas[] = $visita['rota'];
            }
        }

        self::assertSame([], $falhas, "Estas telas dependem de {$desligado} estar ligado.");
    }

    /**
     * @return iterable<string, array{class-string}>
     */
    public static function cadaModulo(): iterable
    {
        foreach (self::modulos() as $modulo) {
            yield $modulo => [$modulo];
        }
    }

    /**
     * @return list<class-string>
     */
    private static function modulos(): array
    {
        return (require CodigoFonte::raiz() . '/config/app.php')['modules'];
    }

    private static function configuracao(string $banco): Config
    {
        return new Config([
            'app' => ['name' => 'Clube', 'env' => 'testing', 'debug' => false],
            'database' => ['dsn' => 'sqlite:' . $banco],
            'auditoria' => ['dsn' => 'sqlite::memory:'],
            'pagamentos' => ['provedor' => 'simulado', 'segredo' => 'segredo-de-teste'],
        ], CodigoFonte::raiz());
    }

    /**
     * @param list<class-string> $modulos
     */
    private function subir(array $modulos): ContainerInterface
    {
        $this->banco = (string) tempnam(sys_get_temp_dir(), 'clube');
        copy(self::$modelo, $this->banco);
        $container = ContainerFactory::create(self::configuracao($this->banco));

        foreach ($modulos as $modulo) {
            $container->get(ModuleManager::class)->register($modulo);
        }

        $container->get(EventoRepository::class)->definirTokenConvite(1, self::TOKEN_CONVITE);
        $inscricaoId = $container->get(InscricaoRepository::class)->salvar(new Inscricao(
            id: null,
            eventoId: 1,
            associadoId: null,
            valor: new Dinheiro(8000),
            situacao: SituacaoInscricao::Pendente,
            convidado: new DadosConvidado('Roberto Lima'),
            codigo: self::CODIGO_INSCRICAO,
        ));
        $this->referencia = $container->get(PagamentoRepository::class)
            ->abrir(Pagamento::novo($inscricaoId, new Dinheiro(8000), 'simulado'))->referencia;

        return $container;
    }

    /**
     * Abre cada rota GET como anônimo, administrador e associado.
     *
     * @param (\Closure(): int)|null $contarAlteracoes
     * @return iterable<array{rota:string, status:int, alterou:bool}>
     */
    private function visitar(ContainerInterface $container, ?\Closure $contarAlteracoes = null): iterable
    {
        $usuarios = $container->get(Connection::class)->pdo()
            ->query("SELECT id FROM usuarios WHERE email IN ('admin@clube.test', 'carlos@clube.test')")
            ->fetchAll(\PDO::FETCH_COLUMN);
        self::assertCount(2, $usuarios);

        foreach ($container->get(RouteCollector::class)->all() as $rota) {
            if ($rota['method'] !== 'GET') {
                continue;
            }
            foreach ([null, ...$usuarios] as $usuario) {
                $_SESSION = $usuario === null ? [] : ['user_id' => (int) $usuario];
                $antes = $contarAlteracoes !== null ? $contarAlteracoes() : 0;
                $status = $container->get(HttpKernel::class)
                    ->handle(new ServerRequest('GET', $this->preencher($rota['path'])))
                    ->getStatusCode();

                yield [
                    'rota' => 'GET ' . $rota['path'],
                    'status' => $status,
                    'alterou' => $contarAlteracoes !== null && $contarAlteracoes() !== $antes,
                ];
            }
        }
    }

    private function preencher(string $caminho): string
    {
        return (string) preg_replace_callback('#\{(\w+)(?::[^{}]+)?\}#', fn (array $m): string => match ($m[1]) {
            'id' => '1',
            'nome' => 'Maria',
            'token' => self::TOKEN_CONVITE,
            'codigo' => self::CODIGO_INSCRICAO,
            'referencia' => $this->referencia,
            default => self::fail("Parâmetro de rota novo: {$m[1]}. Acrescente um exemplo válido em RotasTest::preencher()."),
        }, $caminho);
    }
}
