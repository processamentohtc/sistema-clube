<?php

declare(strict_types=1);

namespace Clube\Tests\Kernel;

use Clube\Kernel\Audit\AccessOccurred;
use Clube\Kernel\Config\Config;
use Clube\Kernel\Container\ContainerFactory;
use Clube\Kernel\Events\EventDispatcher;
use Clube\Kernel\Http\HttpKernel;
use Clube\Kernel\Http\RouteCollector;
use Clube\Tests\BancoDeTeste;
use Nyholm\Psr7\ServerRequest;
use PHPUnit\Framework\TestCase;

/**
 * O que é barrado ou falha também entra na trilha.
 */
final class AuditoriaDeAcessosNegadosTest extends TestCase
{
    public function testTentativasNegadasEFalhasSaoRegistradas(): void
    {
        $container = ContainerFactory::create(new Config([
            'app' => ['name' => 'Clube', 'debug' => false],
            'database' => BancoDeTeste::vazio(),
        ], dirname(__DIR__, 2)));

        $registrados = [];
        $container->get(EventDispatcher::class)->listen(
            AccessOccurred::class,
            function (AccessOccurred $e) use (&$registrados): void {
                $registrados[] = $e->metodo . ' ' . $e->caminho . ' ' . $e->status;
            },
        );

        $rotas = $container->get(RouteCollector::class);
        $rotas->get('/interna', static fn (): string => 'segredo', ['permission' => 'x.ver']);
        $rotas->post('/publica', static fn (): string => 'ok', ['public' => true]);
        $rotas->get('/quebra', static fn (): string => throw new \RuntimeException('falha proposital'), ['public' => true]);

        $kernel = $container->get(HttpKernel::class);
        $kernel->handle(new ServerRequest('GET', '/interna'));
        $kernel->handle(new ServerRequest('POST', '/publica', ['Sec-Fetch-Site' => 'cross-site']));
        self::assertSame(500, $kernel->handle(new ServerRequest('GET', '/quebra'))->getStatusCode());

        self::assertSame(['GET /interna 401', 'POST /publica 403', 'GET /quebra 500'], $registrados);
    }
}
