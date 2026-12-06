<?php

declare(strict_types=1);

namespace Clube\Kernel\Http\Middleware;

use Clube\Kernel\Auth\SessionAuth;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Identifica o usuário da requisição (via sessão) e o coloca no atributo
 * 'user'. Em CLI/testes não há sessão: o usuário fica nulo (anônimo).
 *
 * TODO(API): além da sessão, aceitar token Bearer para o acesso de app.
 */
final class Authenticate implements MiddlewareInterface
{
    public function __construct(private readonly SessionAuth $auth)
    {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $user = $this->auth->usuarioAtual();

        return $handler->handle($request->withAttribute('user', $user));
    }
}
