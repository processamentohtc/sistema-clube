<?php

declare(strict_types=1);

namespace Clube\Tests\Kernel;

use Clube\Kernel\Config\Config;
use Clube\Kernel\Console\GeradorDeModulo;
use Clube\Kernel\Container\ContainerFactory;
use Clube\Kernel\Database\Connection;
use Clube\Kernel\Database\Migrator;
use Clube\Kernel\Database\Seeder;
use Clube\Kernel\Http\HttpKernel;
use Clube\Kernel\Module\Catalogo;
use Clube\Kernel\Module\ModuleManager;
use Clube\Tests\Arquitetura\CodigoFonte;
use Clube\Tests\Arquitetura\SistemaCompletoTestCase;
use Clube\Tests\BancoDeTeste;
use Nyholm\Psr7\ServerRequest;
use PHPUnit\Framework\Attributes\TestWith;

/**
 * O módulo que o comando cria precisa funcionar sem ninguém tocar nele.
 */
final class GeradorDeModuloTest extends SistemaCompletoTestCase
{
    private string $raiz;

    protected function setUp(): void
    {
        parent::setUp();
        $this->raiz = str_replace('\\', '/', sys_get_temp_dir()) . '/clube-gerador-' . bin2hex(random_bytes(4));
        mkdir($this->raiz . '/config', 0o775, true);
        copy(CodigoFonte::raiz() . '/config/modulos.php', $this->raiz . '/config/modulos.php');
    }

    protected function tearDown(): void
    {
        parent::tearDown();
        $arquivos = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($this->raiz, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST,
        );
        foreach ($arquivos as $arquivo) {
            $arquivo->isDir() ? rmdir((string) $arquivo) : unlink((string) $arquivo);
        }
        rmdir($this->raiz);
    }

    public function testModuloCriadoFuncionaDePontaAPonta(): void
    {
        $criados = (new GeradorDeModulo())->gerar(
            $this->raiz,
            'OrdensDeServico',
            'OrdemDeServico',
            'ordens de serviço',
            'ordem de serviço',
            feminino: true,
        );
        self::assertContains('src/Modules/OrdensDeServico/telas/lista.html.twig', $criados);
        self::assertContains('src/Modules/OrdensDeServico/Domain/OrdemDeServicoAlterada.php', $criados, 'Os fatos concordam com o registro: "alterada".');
        foreach ($criados as $arquivo) {
            self::assertDoesNotMatchRegularExpression('/__\w+__/', $arquivo . file_get_contents($this->raiz . '/' . $arquivo));
        }

        $ligados = require $this->raiz . '/config/modulos.php';
        self::assertSame([...self::modulos(), 'Clube\\Modules\\OrdensDeServico\\OrdensDeServicoModule'], $ligados);

        $raiz = $this->raiz;
        spl_autoload_register(static function (string $classe) use ($raiz): void {
            $arquivo = $raiz . '/src/' . str_replace('\\', '/', substr($classe, strlen('Clube\\'))) . '.php';
            if (str_starts_with($classe, 'Clube\\Modules\\OrdensDeServico\\') && is_file($arquivo)) {
                require $arquivo;
            }
        });
        $container = ContainerFactory::create(new Config([
            'app' => [
                'name' => 'Clube',
                'env' => 'testing',
                'pastas_de_modulos' => [CodigoFonte::raiz() . '/src/Modules', $raiz . '/src/Modules'],
            ],
            'database' => BancoDeTeste::vazio(),
            'auditoria' => BancoDeTeste::vazio(),
            'autenticacao' => require CodigoFonte::raiz() . '/config/autenticacao.php',
        ], CodigoFonte::raiz()));
        (new Migrator($container->get(Connection::class), $container->get(Catalogo::class)->migrations()))->run();
        $container->get(Seeder::class)->run();
        foreach ($ligados as $modulo) {
            $container->get(ModuleManager::class)->register($modulo);
        }
        $this->agirComo($container, 'admin@clube.test');
        $kernel = $container->get(HttpKernel::class);

        // Concordância, acentos, menu e registro de demonstração.
        $lista = (string) $kernel->handle(new ServerRequest('GET', '/gestao/ordens-de-servico'))->getBody();
        self::assertStringContainsString('Nova ordem de serviço', $lista);
        self::assertStringContainsString('Demonstração', $lista);
        self::assertStringContainsString('href="/gestao/ordens-de-servico" aria-current="page"', $lista);

        // Mais de uma página, com a busca preservada no endereço.
        for ($i = 1; $i <= 21; $i++) {
            $envio = (new ServerRequest('POST', '/gestao/ordens-de-servico', ['Sec-Fetch-Site' => 'same-origin']))
                ->withParsedBody(['nome' => "Rede nº {$i}"]);
            self::assertSame(303, $kernel->handle($envio)->getStatusCode());
        }
        $busca = (new ServerRequest('GET', '/gestao/ordens-de-servico'))->withQueryParams(['busca' => 'REDE']);
        $pagina = (string) $kernel->handle($busca)->getBody();
        self::assertStringContainsString('Página 1 de 2', $pagina);
        self::assertStringContainsString('?busca=REDE&amp;pagina=2', $pagina);
    }

    #[TestWith(['setores', 'Setor', 'setores', 'setor'])]
    #[TestWith(['Reuniões', 'Reuniao', 'reuniões', 'reunião'])]
    #[TestWith(['Onibus', 'Onibus', 'ônibus', 'ônibus'])]
    #[TestWith(['Quadras', '../Quadra', 'quadras', 'quadra'])]
    #[TestWith(['Quadras', 'Quadra', "quadras'; DROP", 'quadra'])]
    public function testNomesQueNaoServemSaoRecusadosSemCriarNada(string $modulo, string $entidade, string $rotulos, string $rotulo): void
    {
        try {
            (new GeradorDeModulo())->gerar($this->raiz, $modulo, $entidade, $rotulos, $rotulo, feminino: false);
            self::fail('Deveria recusar.');
        } catch (\InvalidArgumentException) {
            self::assertDirectoryDoesNotExist($this->raiz . '/src');
        }
    }

    public function testNaoSobrescreveUmModuloExistente(): void
    {
        $gerador = new GeradorDeModulo();
        $gerador->gerar($this->raiz, 'Quadras', 'Quadra', 'quadras', 'quadra', feminino: true);

        $this->expectExceptionMessage('já existe');
        $gerador->gerar($this->raiz, 'Quadras', 'Quadra', 'quadras', 'quadra', feminino: true);
    }
}
