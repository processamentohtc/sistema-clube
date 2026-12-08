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
 * string (HTML), que é então embrulhada numa resposta 200. Se lançam NaoEncontrado,
 * sai a tela padrão de 404.
 */
final class Dispatcher implements RequestHandlerInterface
{
    public function __construct(
        private readonly ContainerInterface $container,
        private readonly Psr17Factory $psr17,
        private readonly PaginaDeErro $erros,
    ) {
    }

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        /** @var array<string,mixed>|null $route */
        $route = $request->getAttribute('route');
        if (!is_array($route)) {
            return $this->erros->responder($request, 404, 'O endereço pode ter mudado ou sido digitado errado.');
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

        try {
            /** @var mixed $result */
            $result = $callable($request, $vars);
        } catch (NaoEncontrado $e) {
            return $this->erros->responder($request, 404, $e->getMessage());
        }

        if ($result instanceof ResponseInterface) {
            return $result;
        }

        $response = $this->psr17->createResponse()->withHeader('Content-Type', 'text/html; charset=utf-8');
        $response->getBody()->write((string) $result);

        return $response;
    }
}
