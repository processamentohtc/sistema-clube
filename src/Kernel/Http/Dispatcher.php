<?php

declare(strict_types=1);

namespace Clube\Kernel\Http;

use Nyholm\Psr7\Factory\Psr17Factory;
use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Handler final do pipeline: resolve o controller da rota casada (pelo
 * container) e o invoca. Controllers retornam uma Response PSR-7 ou uma
 * string (HTML), que é então embrulhada numa resposta 200.
 */
final class Dispatcher implements RequestHandlerInterface
{
    public function __construct(
        private readonly ContainerInterface $container,
        private readonly Psr17Factory $psr17,
    ) {
    }

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        /** @var array<string,mixed>|null $route */
        $route = $request->getAttribute('route');
        if (!is_array($route)) {
            return $this->html(404, 'Página não encontrada.');
        }

        /** @var array<string,string> $vars */
        $vars = (array) $request->getAttribute('vars', []);
        $handler = $route['handler'];

        if (is_array($handler)) {
            [$class, $method] = $handler;
            $callable = [$this->container->get($class), $method];
        } else {
            $callable = $handler;
        }

        /** @var mixed $result */
        $result = $callable($request, $vars);

        if ($result instanceof ResponseInterface) {
            return $result;
        }

        return $this->html(200, (string) $result);
    }

    private function html(int $status, string $body): ResponseInterface
    {
        $response = $this->psr17->createResponse($status)
            ->withHeader('Content-Type', 'text/html; charset=utf-8');
        $response->getBody()->write($body);

        return $response;
    }
}
