<?php

declare(strict_types=1);

namespace Clube\Tests\Kernel;

use Clube\Kernel\Config\Config;
use Clube\Kernel\Container\ContainerFactory;
use Clube\Kernel\Http\Middleware\VerificarOrigem;
use Nyholm\Psr7\Factory\Psr17Factory;
use Nyholm\Psr7\ServerRequest;
use Nyholm\Psr7Server\ServerRequestCreator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

final class VerificarOrigemTest extends TestCase
{
    /**
     * @param array<string,string> $cabecalhos
     * @param array<string,mixed> $opts
     */
    #[DataProvider('casos')]
    public function testOrigem(int $esperado, string $metodo, array $cabecalhos, array $opts = []): void
    {
        $request = (new ServerRequest($metodo, '/x', $cabecalhos + ['Host' => 'clube.test:8080']))
            ->withAttribute('route', ['opts' => $opts]);

        self::assertSame($esperado, $this->statusDe($request));
    }

    /**
     * A requisição real, montada das variáveis do servidor, traz o Host repetido.
     */
    public function testOrigemConferidaEmRequisicaoMontadaDoServidor(): void
    {
        $psr17 = new Psr17Factory();
        $request = (new ServerRequestCreator($psr17, $psr17, $psr17, $psr17))->fromArrays(
            ['REQUEST_METHOD' => 'POST', 'REQUEST_URI' => '/x', 'HTTP_HOST' => 'clube.test', 'SERVER_PORT' => '8080'],
            ['Host' => 'clube.test', 'Origin' => 'https://clube.test'],
        );

        self::assertSame(200, $this->statusDe($request));
        self::assertSame(403, $this->statusDe($request->withHeader('Origin', 'https://mal.test')));
    }

    private function statusDe(ServerRequestInterface $request): int
    {
        $psr17 = new Psr17Factory();
        $ok = new class ($psr17) implements RequestHandlerInterface {
            public function __construct(private Psr17Factory $psr17)
            {
            }

            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                return $this->psr17->createResponse(200);
            }
        };

        return ContainerFactory::create(new Config(['app' => ['name' => 'Clube']], dirname(__DIR__, 2)))
            ->get(VerificarOrigem::class)->process($request, $ok)->getStatusCode();
    }

    /**
     * @return iterable<string, array{0:int, 1:string, 2:array<string,string>, 3?:array<string,mixed>}>
     */
    public static function casos(): iterable
    {
        yield 'leitura passa' => [200, 'GET', ['Sec-Fetch-Site' => 'cross-site']];
        yield 'mesma origem passa' => [200, 'POST', ['Sec-Fetch-Site' => 'same-origin']];
        yield 'iniciada pela pessoa passa' => [200, 'POST', ['Sec-Fetch-Site' => 'none']];
        yield 'outro site é barrado' => [403, 'POST', ['Sec-Fetch-Site' => 'cross-site']];
        yield 'subdomínio vizinho é barrado' => [403, 'POST', ['Sec-Fetch-Site' => 'same-site']];
        yield 'DELETE também é barrado' => [403, 'DELETE', ['Sec-Fetch-Site' => 'cross-site']];
        yield 'Sec-Fetch-Site prevalece' => [
            403, 'POST', ['Sec-Fetch-Site' => 'cross-site', 'Origin' => 'http://clube.test:8080'],
        ];
        yield 'Origin igual passa' => [200, 'POST', ['Origin' => 'http://clube.test:8080']];
        yield 'Origin igual atrás de proxy HTTPS passa' => [200, 'POST', ['Origin' => 'https://CLUBE.test:8080']];
        yield 'Origin diferente é barrado' => [403, 'POST', ['Origin' => 'http://mal.test']];
        yield 'Origin com outra porta é barrado' => [403, 'POST', ['Origin' => 'http://clube.test:9090']];
        yield 'Origin parecido é barrado' => [403, 'POST', ['Origin' => 'http://clube.test:8080.mal.test']];
        yield 'Origin "null" é barrado' => [403, 'POST', ['Origin' => 'null']];
        yield 'Referer igual passa' => [200, 'POST', ['Referer' => 'http://clube.test:8080/entrar']];
        yield 'Referer diferente é barrado' => [403, 'POST', ['Referer' => 'http://mal.test/clube.test:8080']];
        yield 'sem indicação de origem é barrado' => [403, 'POST', []];
        yield 'token Bearer passa' => [200, 'POST', ['Authorization' => 'Bearer abc']];
        yield 'outra autorização não dispensa' => [403, 'POST', ['Authorization' => 'Basic abc']];
        yield 'rota de máquina passa' => [200, 'POST', [], ['origem_externa' => true]];
    }
}
