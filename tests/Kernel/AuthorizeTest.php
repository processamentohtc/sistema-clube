<?php

declare(strict_types=1);

namespace Clube\Tests\Kernel;

use Clube\Kernel\Config\Config;
use Clube\Kernel\Container\ContainerFactory;
use Clube\Kernel\Http\Middleware\Authorize;
use Clube\Tests\BancoDeTeste;
use Nyholm\Psr7\Factory\Psr17Factory;
use Nyholm\Psr7\ServerRequest;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

final class AuthorizeTest extends TestCase
{
    private Authorize $authorize;
    private RequestHandlerInterface $ok;

    protected function setUp(): void
    {
        $psr17 = new Psr17Factory();
        $this->authorize = ContainerFactory::create(new Config([
            'app' => ['name' => 'Clube'],
            'database' => BancoDeTeste::vazio(),
        ], dirname(__DIR__, 2)))->get(Authorize::class);

        $this->ok = new class ($psr17) implements RequestHandlerInterface {
            public function __construct(private Psr17Factory $psr17)
            {
            }

            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                return $this->psr17->createResponse(200);
            }
        };
    }

    /**
     * @param array<string,mixed> $opts
     * @param array<string,mixed>|null $user
     */
    private function statusDe(array $opts, ?array $user): int
    {
        $request = (new ServerRequest('GET', '/x'))
            ->withAttribute('route', ['opts' => $opts])
            ->withAttribute('user', $user);

        return $this->authorize->process($request, $this->ok)->getStatusCode();
    }

    public function testAreaDaEquipePodeSerSoDaRedeDoClube(): void
    {
        $authorize = ContainerFactory::create(new Config([
            'app' => ['name' => 'Clube', 'rede_interna' => '192.168.0.0/24', 'proxies' => '10.0.0.2'],
            'database' => BancoDeTeste::vazio(),
        ], dirname(__DIR__, 2)))->get(Authorize::class);
        $equipe = ['id' => 1, 'nome' => 'Ana', 'is_admin' => true, 'operacional' => true, 'associado_id' => null];
        $status = fn (array $opts, string $ip, array $cabecalhos = [], ?array $user = null): int => $authorize->process(
            (new ServerRequest('GET', '/x', $cabecalhos, null, '1.1', ['REMOTE_ADDR' => $ip]))
                ->withAttribute('route', ['opts' => $opts])
                ->withAttribute('user', $user ?? $equipe),
            $this->ok,
        )->getStatusCode();

        self::assertSame(200, $status(['area' => 'interno'], '192.168.0.50'));
        self::assertSame(403, $status(['area' => 'interno'], '203.0.113.9'));
        self::assertSame(403, $status(['area' => 'interno'], '203.0.113.9', ['X-Forwarded-For' => '192.168.0.50']), 'Dizer que está na rede não basta.');
        self::assertSame(200, $status(['area' => 'interno'], '10.0.0.2', ['X-Forwarded-For' => '192.168.0.50']), 'A menos que quem diga seja o proxy.');
        self::assertSame(200, $status(['area' => 'conta'], '203.0.113.9'), 'A própria conta, de qualquer lugar.');
        self::assertSame(200, $status(['public' => true], '203.0.113.9'));
        self::assertSame(200, $status(['area' => 'portal'], '203.0.113.9', [], ['associado_id' => 3] + $equipe));
    }

    public function testAnonimoNaRotaInternaRecebe401(): void
    {
        self::assertSame(401, $this->statusDe(['area' => 'interno'], null));
    }

    public function testUsuarioDePortalNaoEntraNaAreaInterna(): void
    {
        $portal = ['operacional' => false, 'associado_id' => 7];
        self::assertSame(403, $this->statusDe(['area' => 'interno'], $portal));
    }

    public function testUsuarioInternoNaoEntraNoPortal(): void
    {
        $interno = ['operacional' => true, 'associado_id' => null];
        self::assertSame(403, $this->statusDe(['area' => 'portal'], $interno));
    }

    public function testAssociadoEntraNoPortal(): void
    {
        $portal = ['operacional' => false, 'associado_id' => 7];
        self::assertSame(200, $this->statusDe(['area' => 'portal'], $portal));
    }

    public function testUsuarioOperacionalSemPermissaoExplicitaEntraNaAreaInterna(): void
    {
        $interno = ['operacional' => true, 'associado_id' => null];
        self::assertSame(200, $this->statusDe(['area' => 'interno'], $interno));
    }

    public function testPropriaContaServeAEquipeEAoPortal(): void
    {
        self::assertSame(200, $this->statusDe(['area' => 'conta'], ['operacional' => true, 'associado_id' => null]));
        self::assertSame(200, $this->statusDe(['area' => 'conta'], ['operacional' => false, 'associado_id' => 7]));
        self::assertSame(401, $this->statusDe(['area' => 'conta'], null));
    }

    public function testPropriaContaNaoServeAMaquinaComToken(): void
    {
        $request = (new ServerRequest('GET', '/conta'))
            ->withAttribute('route', ['opts' => ['area' => 'conta']])
            ->withAttribute('user', ['operacional' => true, 'associado_id' => null])
            ->withAttribute('por_token', true);

        self::assertSame(403, $this->authorize->process($request, $this->ok)->getStatusCode());
    }

    public function testApiSemUsuarioRecebe401(): void
    {
        self::assertSame(401, $this->statusDe(['area' => 'api'], null));
    }

    public function testApiComUsuarioOperacionalEntra(): void
    {
        $integracao = ['operacional' => true, 'associado_id' => null];
        self::assertSame(200, $this->statusDe(['area' => 'api'], $integracao));
    }

    public function testApiNegaUsuarioDePortal(): void
    {
        $portal = ['operacional' => false, 'associado_id' => 7];
        self::assertSame(403, $this->statusDe(['area' => 'api'], $portal));
    }
}
