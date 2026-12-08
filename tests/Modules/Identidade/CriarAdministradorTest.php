<?php

declare(strict_types=1);

namespace Clube\Tests\Modules\Identidade;

use Clube\Kernel\Config\Config;
use Clube\Kernel\Container\ContainerFactory;
use Clube\Kernel\Database\Connection;
use Clube\Kernel\Http\HttpKernel;
use Clube\Kernel\Module\ModuleManager;
use Clube\Kernel\Rbac\PermissoesDosModulos;
use Clube\Modules\Identidade\Application\CriarAdministrador;
use Clube\Modules\Identidade\IdentidadeModule;
use Clube\Modules\Identidade\Presentation\CriarAdministradorCommand;
use Clube\Tests\BancoDeTeste;
use Nyholm\Psr7\ServerRequest;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * A primeira conta de uma instalação de verdade, onde não há dados de demonstração.
 */
final class CriarAdministradorTest extends TestCase
{
    private ContainerInterface $container;

    protected function setUp(): void
    {
        $_SESSION = [];
        $raiz = dirname(__DIR__, 3);
        $this->container = ContainerFactory::create(new Config([
            'app' => ['name' => 'Clube', 'env' => 'production'],
            'database' => BancoDeTeste::vazio(),
            'auditoria' => BancoDeTeste::vazio(),
            'autenticacao' => require $raiz . '/config/autenticacao.php',
        ], $raiz));
        BancoDeTeste::migrar($this->container->get(Connection::class));
        $this->container->get(PermissoesDosModulos::class)->sincronizar();
        $this->container->get(ModuleManager::class)->register(IdentidadeModule::class);
    }

    protected function tearDown(): void
    {
        $_SESSION = [];
    }

    public function testCriaEAPessoaEntra(): void
    {
        $criar = $this->container->get(CriarAdministrador::class);
        $criar->executar('Ana Souza', 'Ana@Clube.test', 'saque e voleio');

        $resposta = $this->container->get(HttpKernel::class)->handle(
            (new ServerRequest('POST', '/entrar', ['Sec-Fetch-Site' => 'same-origin']))
                ->withParsedBody(['meio' => 'senha', 'email' => 'ana@clube.test', 'senha' => 'saque e voleio'])
        );
        self::assertSame(302, $resposta->getStatusCode());

        $this->expectExceptionMessage('Já existe uma conta com este e-mail.');
        $criar->executar('Outra Ana', 'ana@clube.test', 'saque e voleio');
    }

    #[TestWith(['Ana Souza', 'ana@clube.test', 'curta'])]
    #[TestWith(['Ana Souza', 'sem-arroba', 'saque e voleio'])]
    #[TestWith(['', 'ana@clube.test', 'saque e voleio'])]
    public function testRecusaSemCriarNada(string $nome, string $email, string $senha): void
    {
        try {
            $this->container->get(CriarAdministrador::class)->executar($nome, $email, $senha);
            self::fail('Deveria recusar.');
        } catch (\DomainException | \InvalidArgumentException) {
            self::assertSame(0, $this->contas());
        }
    }

    /**
     * @param list<string> $respostas
     */
    #[TestWith([['Ana Souza', 'ana@clube.test', 'saque e voleio', 'saque e voleio'], 0, 1])]
    #[TestWith([['Ana Souza', 'ana@clube.test', 'saque e voleio', 'saque e smash'], 1, 0])]
    public function testComandoPerguntaASenhaDuasVezes(array $respostas, int $status, int $contas): void
    {
        if (PHP_OS_FAMILY === 'Windows') {
            self::markTestSkipped('No Windows, a senha oculta só se digita em um teclado de verdade. O GitHub confere.');
        }
        $testador = new CommandTester($this->container->get(CriarAdministradorCommand::class));
        $testador->setInputs($respostas);

        self::assertSame($status, $testador->execute([]), $testador->getDisplay());
        self::assertSame($contas, $this->contas());
    }

    private function contas(): int
    {
        return (int) $this->container->get(Connection::class)->db()->fetchOne('SELECT COUNT(*) FROM usuarios');
    }
}
