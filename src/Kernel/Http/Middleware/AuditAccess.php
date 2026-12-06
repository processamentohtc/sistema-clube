<?php

declare(strict_types=1);

namespace Clube\Kernel\Http\Middleware;

use Clube\Kernel\Audit\AccessOccurred;
use Clube\Kernel\Events\EventDispatcher;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Registra o acesso disparando um evento — a auditoria reage a ele.
 * O middleware não conhece "como" a auditoria grava; só anuncia o fato.
 */
final class AuditAccess implements MiddlewareInterface
{
    public function __construct(private readonly EventDispatcher $events)
    {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $response = $handler->handle($request);

        $user = $request->getAttribute('user');
        $nome = is_array($user) ? ($user['nome'] ?? 'desconhecido') : 'anônimo';

        $server = $request->getServerParams();
        $ip = $server['REMOTE_ADDR'] ?? ($request->getHeaderLine('X-Forwarded-For') ?: 'desconhecido');

        $this->events->dispatch(new AccessOccurred(
            metodo: $request->getMethod(),
            caminho: $request->getUri()->getPath(),
            status: $response->getStatusCode(),
            usuario: (string) $nome,
            ip: (string) $ip,
            navegador: $request->getHeaderLine('User-Agent') ?: 'desconhecido',
        ));

        return $response;
    }
}
