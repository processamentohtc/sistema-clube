<?php

declare(strict_types=1);

namespace Clube\Kernel\Http;

use Clube\Kernel\Http\Middleware\AuditAccess;
use Clube\Kernel\Http\Middleware\Authenticate;
use Clube\Kernel\Http\Middleware\Authorize;
use Clube\Kernel\Http\Middleware\ErrorHandler;
use Clube\Kernel\Http\Middleware\RoutingMiddleware;
use Clube\Kernel\Http\Middleware\VerificarOrigem;
use Nyholm\Psr7Server\ServerRequestCreator;
use Nyholm\Psr7\Factory\Psr17Factory;
use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Orquestra o ciclo de uma requisição HTTP.
 *
 * Ordem do pipeline: tratamento de erros -> roteamento -> autenticação ->
 * auditoria de acesso -> autorização (negar por padrão) -> verificação de origem
 * (CSRF) -> despacho. A auditoria vem ANTES de tudo que pode barrar, para a
 * tentativa negada também ficar na trilha.
 */
final class HttpKernel
{
    public function __construct(
        private readonly ContainerInterface $container,
        private readonly RouteCollector $routes,
        private readonly Psr17Factory $psr17,
        private readonly Emitter $emitter,
    ) {
    }

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $final = new Dispatcher($this->container, $this->psr17);

        $queue = [
            $this->container->get(ErrorHandler::class),
            new RoutingMiddleware(new Router($this->routes), $this->psr17),
            $this->container->get(Authenticate::class),
            $this->container->get(AuditAccess::class),
            $this->container->get(Authorize::class),
            $this->container->get(VerificarOrigem::class),
        ];

        return (new Pipeline($queue, $final))->handle($request);
    }

    public function handleAndSend(): void
    {
        $creator = new ServerRequestCreator(
            $this->psr17,
            $this->psr17,
            $this->psr17,
            $this->psr17,
        );

        $this->emitter->emit($this->handle($creator->fromGlobals()));
    }
}
