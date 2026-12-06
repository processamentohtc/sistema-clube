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
 * Autorização com NEGAR POR PADRÃO e separação interno × portal.
 *
 * Ordem (ver doc 08):
 *  1. rota 'public' => passa;
 *  2. sem usuário => 401;
 *  3. área 'portal' => exige usuário de portal (vinculado a um associado);
 *  4. área 'interno' (padrão) => exige ACESSO OPERACIONAL e, se declarada,
 *     a permissão específica no motor central (RBAC);
 *  5. na dúvida, nega.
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

        /** @var array<string,mixed>|null $user */
        $user = $request->getAttribute('user');
        if ($user === null) {
            return $this->deny(401, 'É necessário entrar para acessar esta página.');
        }

        $area = $opts['area'] ?? 'interno';

        if ($area === 'portal') {
            if (($user['associado_id'] ?? null) === null) {
                return $this->deny(403, 'Área exclusiva de associados.');
            }

            return $handler->handle($request);
        }

        // Área interna: exige acesso operacional (barra usuários de portal).
        if (($user['operacional'] ?? false) !== true) {
            return $this->deny(403, 'Você não tem acesso à área interna.');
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
