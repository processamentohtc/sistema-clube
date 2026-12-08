<?php

declare(strict_types=1);

namespace Clube\Tests\Kernel;

use Clube\Kernel\Application;
use Clube\Kernel\Http\HttpKernel;
use Nyholm\Psr7\ServerRequest;
use PHPUnit\Framework\TestCase;

final class HttpKernelTest extends TestCase
{
    private HttpKernel $kernel;

    protected function setUp(): void
    {
        $app = Application::bootstrap(dirname(__DIR__, 2));
        $this->kernel = $app->get(HttpKernel::class);
    }

    public function testPaginaInicialEhPublicaERetorna200(): void
    {
        $resposta = $this->kernel->handle(new ServerRequest('GET', '/'));

        self::assertSame(200, $resposta->getStatusCode());
        self::assertStringContainsString('Bem-vindo', (string) $resposta->getBody());
    }

    public function testRotaComParametroDeCaminho(): void
    {
        $resposta = $this->kernel->handle(new ServerRequest('GET', '/hello/Maria'));

        self::assertSame(200, $resposta->getStatusCode());
        self::assertStringContainsString('Maria', (string) $resposta->getBody());
    }

    public function testRotaInexistenteRetorna404(): void
    {
        $resposta = $this->kernel->handle(new ServerRequest('GET', '/nao-existe'));

        self::assertSame(404, $resposta->getStatusCode());
    }

    public function testPaginaDeLoginEhPublica(): void
    {
        $resposta = $this->kernel->handle(new ServerRequest('GET', '/entrar'));

        self::assertSame(200, $resposta->getStatusCode());
        self::assertStringContainsString('Entrar', (string) $resposta->getBody());
    }

    public function testAreaInternaExigeLogin(): void
    {
        // Negar por padrão: sem sessão, a rota privada responde 401.
        $resposta = $this->kernel->handle(new ServerRequest('GET', '/associados'));

        self::assertSame(401, $resposta->getStatusCode());
    }

    public function testPortalExigeLogin(): void
    {
        $resposta = $this->kernel->handle(new ServerRequest('GET', '/portal'));

        self::assertSame(401, $resposta->getStatusCode());
    }

    public function testPaginaDePrivacidadeEhPublica(): void
    {
        $resposta = $this->kernel->handle(new ServerRequest('GET', '/privacidade'));

        self::assertSame(200, $resposta->getStatusCode());
        self::assertStringContainsString('Privacidade', (string) $resposta->getBody());
    }

    public function testFormularioEnviadoDeOutroSiteEBarrado(): void
    {
        $deFora = new ServerRequest('POST', '/entrar', ['Sec-Fetch-Site' => 'cross-site']);
        self::assertSame(403, $this->kernel->handle($deFora)->getStatusCode());

        $daqui = new ServerRequest('POST', '/entrar', ['Sec-Fetch-Site' => 'same-origin']);
        self::assertSame(200, $this->kernel->handle($daqui)->getStatusCode());
    }

    public function testTodaRespostaLevaOsCabecalhosDeSeguranca(): void
    {
        foreach (['/', '/nao-existe', '/associados'] as $caminho) {
            $resposta = $this->kernel->handle(new ServerRequest('GET', $caminho));

            self::assertStringContainsString("frame-ancestors 'none'", $resposta->getHeaderLine('Content-Security-Policy'));
            self::assertStringContainsString("script-src 'self'; style-src 'self';", $resposta->getHeaderLine('Content-Security-Policy'));
            self::assertSame('nosniff', $resposta->getHeaderLine('X-Content-Type-Options'));
            self::assertSame('same-origin', $resposta->getHeaderLine('Referrer-Policy'));
            self::assertSame('no-store', $resposta->getHeaderLine('Cache-Control'));
        }
    }

    public function testApiSemTokenRetorna401EmJson(): void
    {
        $resposta = $this->kernel->handle(new ServerRequest('GET', '/api/v1/associados'));

        self::assertSame(401, $resposta->getStatusCode());
        self::assertStringContainsString('application/json', $resposta->getHeaderLine('Content-Type'));
        self::assertStringContainsString('erro', (string) $resposta->getBody());
    }
}
