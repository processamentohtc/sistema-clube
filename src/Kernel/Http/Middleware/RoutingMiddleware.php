<?php

declare(strict_types=1);

namespace Clube\Kernel\Http\Middleware;

use Clube\Kernel\Http\PaginaDeErro;
use Clube\Kernel\Http\Router;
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
        private readonly PaginaDeErro $erros,
    ) {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $caminho = $request->getUri()->getPath();
        if (preg_match('/^[^\p{Cc}]*$/u', rawurldecode($caminho)) !== 1) {
            return $this->naoEncontrada($request); // não é texto válido
        }

        [$status, $route, $vars] = $this->router->match($request->getMethod(), $caminho);

        if ($status === Router::NOT_FOUND) {
            return $this->naoEncontrada($request);
        }

        if ($status === Router::METHOD_NOT_ALLOWED) {
            return $this->erros->responder($request, 405, 'Este endereço não abre diretamente. Volte ao início e tente por lá.');
        }

        $request = $request
            ->withAttribute('route', $route)
            ->withAttribute('vars', $vars);

        return $handler->handle($request);
    }

    private function naoEncontrada(ServerRequestInterface $request): ResponseInterface
    {
        return $this->erros->responder($request, 404, 'O endereço pode ter mudado ou sido digitado errado.');
    }
}
