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
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;

/**
 * Sobe o sistema inteiro com os dados do seed, em um banco temporário, para os
 * testes que percorrem todas as rotas.
 */
abstract class SistemaCompletoTestCase extends TestCase
{
    protected const string TOKEN_CONVITE = 'cvt_00000000000000000000000000000001';
    protected const string CODIGO_INSCRICAO = 'ins_00000000000000000000000000000001';

    /** Banco já migrado e semeado uma vez; cada teste usa uma cópia (as senhas do seed são lentas de propósito). */
    private static string $modelo = '';

    private string $referencia = '';

    /** @var list<string> */
    private array $bancos = [];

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
        array_map('unlink', $this->bancos);
        $this->bancos = [];
    }

    /**
     * @return list<class-string>
     */
    protected static function modulos(): array
    {
        return (require CodigoFonte::raiz() . '/config/app.php')['modules'];
    }

    /**
     * @param list<class-string> $modulos
     */
    protected function subir(array $modulos): ContainerInterface
    {
        $banco = (string) tempnam(sys_get_temp_dir(), 'clube');
        $this->bancos[] = $banco;
        copy(self::$modelo, $banco);
        $container = ContainerFactory::create(self::configuracao($banco));
        // Banco descartável: dispensa esperar o disco a cada gravação.
        $container->get(Connection::class)->pdo()->exec('PRAGMA synchronous = OFF; PRAGMA journal_mode = MEMORY');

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
     * Passa a agir como esta conta do seed; nulo é visitante sem login.
     */
    protected function agirComo(ContainerInterface $container, ?string $email): void
    {
        $_SESSION = [];
        if ($email !== null) {
            $stmt = $container->get(Connection::class)->pdo()->prepare('SELECT id FROM usuarios WHERE email = ?');
            $stmt->execute([$email]);
            $id = $stmt->fetchColumn();
            self::assertNotFalse($id, "Conta {$email} não existe no seed.");
            $_SESSION['user_id'] = (int) $id;
        }
    }

    /**
     * Abre cada rota GET como visitante, administrador e associado.
     *
     * @param (\Closure(): int)|null $contarAlteracoes
     * @return iterable<array{rota:string, status:int, corpo:string, alterou:bool}>
     */
    protected function visitar(ContainerInterface $container, ?\Closure $contarAlteracoes = null): iterable
    {
        foreach ($container->get(RouteCollector::class)->all() as $rota) {
            if ($rota['method'] !== 'GET') {
                continue;
            }
            foreach ([null, 'admin@clube.test', 'carlos@clube.test'] as $conta) {
                $this->agirComo($container, $conta);
                $antes = $contarAlteracoes !== null ? $contarAlteracoes() : 0;
                $resposta = $container->get(HttpKernel::class)
                    ->handle(new ServerRequest('GET', $this->preencher($rota['path'])));

                yield [
                    'rota' => 'GET ' . $rota['path'],
                    'status' => $resposta->getStatusCode(),
                    'corpo' => (string) $resposta->getBody(),
                    'alterou' => $contarAlteracoes !== null && $contarAlteracoes() !== $antes,
                ];
            }
        }
    }

    /**
     * Troca os parâmetros do caminho por exemplos que existem no banco do teste.
     */
    protected function preencher(string $caminho): string
    {
        return (string) preg_replace_callback('#\{(\w+)(?::[^{}]+)?\}#', fn (array $m): string => match ($m[1]) {
            'id' => '1',
            'nome' => 'Maria',
            'token' => self::TOKEN_CONVITE,
            'codigo' => self::CODIGO_INSCRICAO,
            'referencia' => $this->referencia,
            default => self::fail("Parâmetro de rota novo: {$m[1]}. Acrescente um exemplo válido em preencher()."),
        }, $caminho);
    }

    private static function configuracao(string $banco): Config
    {
        return new Config([
            'app' => ['name' => 'Clube', 'env' => 'testing', 'debug' => false],
            'database' => ['dsn' => 'sqlite:' . $banco],
            'auditoria' => ['dsn' => 'sqlite::memory:'],
            'pagamentos' => ['provedor' => 'simulado', 'segredo' => 'segredo-de-teste'],
            'autenticacao' => ['tentativas' => ['por_conta' => 2, 'por_endereco' => 3]],
            'seguranca' => ['inscricoes_publicas' => ['limite' => 1000]],
        ], CodigoFonte::raiz());
    }
}
