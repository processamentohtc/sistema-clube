<?php

declare(strict_types=1);

namespace Clube\Kernel\Http\Middleware;

use Clube\Kernel\Http\Router;
use Nyholm\Psr7\Factory\Psr17Factory;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Casa a rota e guarda nos atributos da requisição a rota e as variáveis
 * de caminho, para os middlewares seguintes e o despacho usarem.
 */
final class RoutingMiddleware implements MiddlewareInterface
{
    public function __construct(
        private readonly Router $router,
        private readonly Psr17Factory $psr17,
    ) {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $caminho = $request->getUri()->getPath();
        if (preg_match('/^[^\p{Cc}]*$/u', rawurldecode($caminho)) !== 1) {
            return $this->plain(404, 'Página não encontrada.'); // não é texto válido
        }

        [$status, $route, $vars] = $this->router->match($request->getMethod(), $caminho);

        if ($status === Router::NOT_FOUND) {
            return $this->plain(404, 'Página não encontrada.');
        }

        if ($status === Router::METHOD_NOT_ALLOWED) {
            return $this->plain(405, 'Método não permitido.');
        }

        $request = $request
            ->withAttribute('route', $route)
            ->withAttribute('vars', $vars);

        return $handler->handle($request);
    }

    private function plain(int $status, string $message): ResponseInterface
    {
        $response = $this->psr17->createResponse($status)
            ->withHeader('Content-Type', 'text/html; charset=utf-8');
        $response->getBody()->write($message);

        return $response;
    }
}
