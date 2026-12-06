<?php

declare(strict_types=1);

namespace Clube\Kernel\Http\Middleware;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Identifica o usuário da requisição e o coloca no atributo 'user'.
 *
 * ESQUELETO: ainda não há login real. Aqui entrará, no MVP, a sessão (web)
 * e o token Bearer (API). Por ora o usuário é sempre nulo (anônimo).
 */
final class Authenticate implements MiddlewareInterface
{
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $user = null; // TODO(MVP): resolver de sessão/token.

        return $handler->handle($request->withAttribute('user', $user));
    }
}
