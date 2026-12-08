<?php

declare(strict_types=1);

namespace Clube\Tests\Kernel;

use Clube\Kernel\Config\Config;
use Clube\Kernel\Container\ContainerFactory;
use Clube\Kernel\Http\HttpKernel;
use Clube\Kernel\Http\NaoEncontrado;
use Clube\Kernel\Http\RouteCollector;
use Clube\Tests\BancoDeTeste;
use Nyholm\Psr7\ServerRequest;
use PHPUnit\Framework\TestCase;

final class PaginaDeErroTest extends TestCase
{
    private HttpKernel $kernel;

    protected function setUp(): void
    {
        $_SESSION = [];
        $container = ContainerFactory::create(new Config([
            'app' => ['name' => 'Clube', 'env' => 'testing', 'debug' => false],
            'database' => BancoDeTeste::vazio(),
            'auditoria' => BancoDeTeste::vazio(),
        ], dirname(__DIR__, 2)));
        $rotas = $container->get(RouteCollector::class);
        $rotas->get('/falha', static fn () => throw new \RuntimeException('segredo do servidor'), ['public' => true]);
        $rotas->get('/sumiu', static fn () => throw new NaoEncontrado('Este <b>registro</b> não existe.'), ['public' => true]);
        $rotas->get('/api/v1/sumiu', static fn () => throw new NaoEncontrado('Não existe.'), ['public' => true]);
        $rotas->get('/privada/3', static fn (): string => 'conteúdo', ['permission' => 'x.ver']);
        $rotas->post('/privada/3', static fn (): string => 'conteúdo', ['permission' => 'x.ver']);
        $this->kernel = $container->get(HttpKernel::class);
    }

    public function testFalhaInternaNaoRevelaDetalhes(): void
    {
        [$status, $corpo] = $this->pedir('GET', '/falha');

        self::assertSame(500, $status);
        self::assertStringContainsString('Algo não funcionou', $corpo);
        self::assertStringNotContainsString('segredo', $corpo);
    }

    public function testControllerSoLancaNaoEncontrado(): void
    {
        [$status, $corpo] = $this->pedir('GET', '/sumiu');

        self::assertSame(404, $status);
        self::assertStringContainsString('Este &lt;b&gt;registro&lt;/b&gt; não existe.', $corpo);
        self::assertStringContainsString('Ir para o início', $corpo);
    }

    public function testSemEntrarOfereceVoltarATelaPedida(): void
    {
        [$status, $corpo] = $this->pedir('GET', '/privada/3');
        self::assertSame(401, $status);
        self::assertStringContainsString('href="/entrar?para=%2Fprivada%2F3"', $corpo);

        // Um envio não se repete sozinho: volta só para a entrada, dizendo que nada mudou.
        [$status, $corpo] = $this->pedir('POST', '/privada/3');
        self::assertSame(401, $status);
        self::assertStringContainsString('nada foi alterado', $corpo);
        self::assertStringContainsString('href="/entrar"', $corpo);
    }

    public function testApiRecebeJson(): void
    {
        self::assertSame([404, '{"erro":"Não existe."}'], $this->pedir('GET', '/api/v1/sumiu'));
        self::assertStringStartsWith('{"erro":', $this->pedir('GET', '/api/v1/inexistente')[1]);
    }

    /**
     * @return array{int, string}
     */
    private function pedir(string $metodo, string $caminho): array
    {
        $resposta = $this->kernel->handle(new ServerRequest($metodo, $caminho, ['Sec-Fetch-Site' => 'same-origin']));

        return [$resposta->getStatusCode(), (string) $resposta->getBody()];
    }
}
