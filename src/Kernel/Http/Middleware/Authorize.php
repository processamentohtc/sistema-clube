<?php

declare(strict_types=1);

namespace Clube\Kernel\Http\Middleware;

use Clube\Kernel\Rbac\AccessControl;
use Nyholm\Psr7\Factory\Psr17Factory;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Autorização com a regra NEGAR POR PADRÃO:
 *  - rota marcada 'public' => passa;
 *  - sem usuário => 401;
 *  - rota com 'permission' => exige a permissão no motor central (RBAC);
 *  - na dúvida, nega.
 */
final class Authorize implements MiddlewareInterface
{
    public function __construct(
        private readonly AccessControl $rbac,
        private readonly Psr17Factory $psr17,
    ) {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        /** @var array<string,mixed>|null $route */
        $route = $request->getAttribute('route');
        /** @var array<string,mixed> $opts */
        $opts = is_array($route) ? ($route['opts'] ?? []) : [];

        if (($opts['public'] ?? false) === true) {
            return $handler->handle($request);
        }

        $user = $request->getAttribute('user');
        if ($user === null) {
            return $this->deny(401, 'É necessário entrar para acessar esta página.');
        }

        $permission = $opts['permission'] ?? null;
        if (is_string($permission) && !$this->rbac->allows($user, $permission)) {
            return $this->deny(403, 'Você não tem permissão para esta ação.');
        }

        return $handler->handle($request);
    }

    private function deny(int $status, string $message): ResponseInterface
    {
        $response = $this->psr17->createResponse($status)
            ->withHeader('Content-Type', 'text/html; charset=utf-8');
        $response->getBody()->write($message);

        return $response;
    }
}
