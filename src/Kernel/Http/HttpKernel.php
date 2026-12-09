<?php

declare(strict_types=1);

namespace Clube\Kernel\Http;

use Clube\Kernel\Http\Middleware\AuditAccess;
use Clube\Kernel\Http\Middleware\Authenticate;
use Clube\Kernel\Http\Middleware\Authorize;
use Clube\Kernel\Http\Middleware\CabecalhosDeSeguranca;
use Clube\Kernel\Http\Middleware\ErrorHandler;
use Clube\Kernel\Http\Middleware\ExigirEnderecoOficial;
use Clube\Kernel\Http\Middleware\LimitarTamanho;
use Clube\Kernel\Http\Middleware\RoutingMiddleware;
use Clube\Kernel\Http\Middleware\VerificarOrigem;
use Clube\Kernel\Support\ErrosDoPhp;
use Nyholm\Psr7\Factory\Psr17Factory;
use Nyholm\Psr7Server\ServerRequestCreator;
use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Log\LoggerInterface;

/**
 * Orquestra o ciclo de uma requisição HTTP.
 *
 * Ordem do pipeline: cabeçalhos de segurança -> tratamento de erros -> endereço oficial -> roteamento ->
 * autenticação -> auditoria de acesso -> limite de tamanho -> autorização (negar por padrão) -> verificação de origem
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
        $erros = $this->container->get(PaginaDeErro::class);
        $final = new Dispatcher($this->container, $this->psr17, $erros);

        $queue = [
            $this->container->get(CabecalhosDeSeguranca::class),
            $this->container->get(ErrorHandler::class),
            $this->container->get(ExigirEnderecoOficial::class),
            new RoutingMiddleware(new Router($this->routes), $erros),
            $this->container->get(Authenticate::class),
            $this->container->get(AuditAccess::class),
            $this->container->get(LimitarTamanho::class),
            $this->container->get(Authorize::class),
            $this->container->get(VerificarOrigem::class),
        ];

        return (new Pipeline($queue, $final))->handle($request);
    }

    public function handleAndSend(): void
    {
        ErrosDoPhp::registrarEm($this->container->get(LoggerInterface::class));

        $creator = new ServerRequestCreator(
            $this->psr17,
            $this->psr17,
            $this->psr17,
            $this->psr17,
        );

        $this->emitter->emit($this->handle($creator->fromGlobals()));
    }
}
