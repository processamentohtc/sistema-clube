<?php

declare(strict_types=1);

namespace Clube\Tests\Arquitetura;

use Clube\Kernel\Auth\SessionAuth;
use Clube\Kernel\Config\Config;
use Clube\Kernel\Container\ContainerFactory;
use Clube\Kernel\Database\Connection;
use Clube\Kernel\Database\Seeder;
use Clube\Kernel\Http\HttpKernel;
use Clube\Kernel\Http\RouteCollector;
use Clube\Kernel\Module\ModuleManager;
use Clube\Tests\BancoDeTeste;
use Nyholm\Psr7\ServerRequest;
use PHPUnit\Framework\TestCase;
use Psr\Clock\ClockInterface;
use Psr\Container\ContainerInterface;

/**
 * Sobe o sistema inteiro com os dados do seed, em um banco temporário, para os
 * testes que percorrem todas as rotas.
 */
abstract class SistemaCompletoTestCase extends TestCase
{
    /** @var array<string,string> parâmetro de endereço => exemplo que existe no banco do teste */
    private array $parametros = [];

    protected function setUp(): void
    {
        $_SESSION = [];
    }

    protected function tearDown(): void
    {
        $_SESSION = [];
        self::correio();
        @rmdir(self::pastaDoCorreio());
        @unlink(self::arquivoDoSimulador());
    }

    /**
     * @return list<class-string>
     */
    protected static function modulos(): array
    {
        return require CodigoFonte::raiz() . '/config/modulos.php';
    }

    /**
     * @param list<class-string> $modulos
     * @param ClockInterface|null $relogio no lugar do relógio de verdade
     */
    protected function subir(array $modulos, ?ClockInterface $relogio = null): ContainerInterface
    {
        @unlink(self::arquivoDoSimulador());
        $container = ContainerFactory::create(self::configuracao());
        if ($relogio !== null && $container instanceof \DI\Container) {
            $container->set(ClockInterface::class, $relogio);
        }
        $conexao = $container->get(Connection::class);
        BancoDeTeste::migrar($conexao);
        $container->get(Seeder::class)->run();

        foreach ($modulos as $modulo) {
            $container->get(ModuleManager::class)->register($modulo);
        }

        $this->parametros = ['id' => '1'];
        foreach (glob(CodigoFonte::raiz() . '/tests/Modules/*/preparo.php') ?: [] as $arquivo) {
            $this->parametros += (require $arquivo)($container);
        }

        return $container;
    }

    /**
     * Passa a agir como esta conta do seed; nulo é visitante sem login.
     */
    protected function agirComo(ContainerInterface $container, ?string $email): void
    {
        $_SESSION = [];
        if ($email !== null) {
            $id = $container->get(Connection::class)->db()->fetchOne('SELECT id FROM usuarios WHERE email = ?', [$email]);
            self::assertNotFalse($id, "Conta {$email} não existe no seed.");
            $container->get(SessionAuth::class)->abrir((int) $id);
        }
    }

    /**
     * Abre cada rota GET como visitante, administrador e associado.
     *
     * @param (\Closure(): string)|null $retratar
     * @return iterable<array{rota:string, status:int, corpo:string, baixa:bool, alterou:bool}>
     */
    protected function visitar(ContainerInterface $container, ?\Closure $retratar = null): iterable
    {
        foreach ($container->get(RouteCollector::class)->all() as $rota) {
            if ($rota['method'] !== 'GET') {
                continue;
            }
            foreach ([null, 'admin@clube.test', 'carlos@clube.test'] as $conta) {
                $this->agirComo($container, $conta);
                $antes = $retratar !== null ? $retratar() : '';
                $resposta = $container->get(HttpKernel::class)
                    ->handle(new ServerRequest('GET', $this->preencher($rota['path'])));

                yield [
                    'rota' => 'GET ' . $rota['path'],
                    'status' => $resposta->getStatusCode(),
                    'corpo' => (string) $resposta->getBody(),
                    'baixa' => str_starts_with($resposta->getHeaderLine('Content-Disposition'), 'attachment')
                        && $resposta->getHeaderLine('X-Content-Type-Options') === 'nosniff',
                    'alterou' => $retratar !== null && $retratar() !== $antes,
                ];
            }
        }
    }

    /**
     * Troca os parâmetros do caminho por exemplos que existem no banco do teste.
     */
    protected function preencher(string $caminho): string
    {
        return (string) preg_replace_callback(
            '#\{(\w+)(?::(?:[^{}]|\{[^{}]*\})+)?\}#',
            fn (array $m): string => $this->parametros[$m[1]]
                ?? self::fail("Parâmetro de rota novo: {$m[1]}. Devolva um exemplo em tests/Modules/<Módulo>/preparo.php."),
            $caminho,
        );
    }

    protected static function pastaDoCorreio(): string
    {
        return sys_get_temp_dir() . '/clube-correio-' . getmypid();
    }

    /**
     * E-mails enviados até agora. Ler esvazia a caixa.
     *
     * @return list<string>
     */
    protected static function correio(): array
    {
        $arquivos = glob(self::pastaDoCorreio() . '/*.txt') ?: [];
        $cartas = array_map(static fn (string $a): string => (string) file_get_contents($a), $arquivos);
        array_map(unlink(...), $arquivos);

        return $cartas;
    }

    /**
     * Um por processo de teste, e apagado a cada subida: ninguém herda o que outro simulou.
     */
    protected static function arquivoDoSimulador(): string
    {
        return sys_get_temp_dir() . '/clube-legado-' . getmypid() . '.json';
    }

    private static function configuracao(): Config
    {
        return new Config([
            'app' => ['name' => 'Clube', 'env' => 'testing', 'debug' => false, 'url' => 'https://clube.teste'],
            'backup' => ['chave' => str_repeat('a1', 32)],
            'correio' => ['dsn' => 'arquivo', 'pasta' => self::pastaDoCorreio()],
            'database' => BancoDeTeste::vazio(),
            'auditoria' => BancoDeTeste::vazio(),
            'pagamentos' => ['provedor' => 'simulado', 'segredo' => 'segredo-de-teste'],
            'legado' => ['fonte' => 'simulada', 'arquivo_do_simulador' => self::arquivoDoSimulador()],
            'autenticacao' => ['tentativas' => ['por_conta' => 2, 'por_endereco' => 3]]
                + require CodigoFonte::raiz() . '/config/autenticacao.php',
            'seguranca' => ['inscricoes_publicas' => ['limite' => 1000]],
        ], CodigoFonte::raiz());
    }
}
