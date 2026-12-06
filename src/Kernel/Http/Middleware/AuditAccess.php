<?php

declare(strict_types=1);

namespace Clube\Kernel\Http\Middleware;

use Clube\Kernel\Audit\AccessOccurred;
use Clube\Kernel\Audit\AuditContext;
use Clube\Kernel\Events\EventDispatcher;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Registra o acesso disparando um evento — a auditoria reage a ele.
 * O middleware não conhece "como" a auditoria grava; só anuncia o fato.
 *
 * Antes de processar, fixa o CONTEXTO do ator (quem/de onde/qual agente) para
 * que os eventos de domínio disparados dentro dos casos de uso saibam quem agiu.
 */
final class AuditAccess implements MiddlewareInterface
{
    public function __construct(
        private readonly EventDispatcher $events,
        private readonly AuditContext $contexto,
    ) {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $user = $request->getAttribute('user');
        $nome = is_array($user) ? ($user['nome'] ?? 'desconhecido') : 'anônimo';
        $usuarioId = is_array($user) && isset($user['id']) ? (int) $user['id'] : null;

        $server = $request->getServerParams();
        $ip = $server['REMOTE_ADDR'] ?? ($request->getHeaderLine('X-Forwarded-For') ?: 'desconhecido');
        $userAgent = $request->getHeaderLine('User-Agent') ?: 'desconhecido';

        // Contexto para os eventos de domínio que ocorrerão ao processar a requisição.
        $this->contexto->definir((string) $nome, $usuarioId, (string) $ip, $userAgent);

        $response = $handler->handle($request);

        $this->events->dispatch(new AccessOccurred(
            metodo: $request->getMethod(),
            caminho: $request->getUri()->getPath(),
            status: $response->getStatusCode(),
            usuario: (string) $nome,
            ip: (string) $ip,
            navegador: $userAgent,
            usuarioId: $usuarioId,
        ));

        return $response;
    }
}
