<?php

declare(strict_types=1);

namespace Clube\Kernel\Http\Middleware;

use Clube\Kernel\Audit\AccessOccurred;
use Clube\Kernel\Audit\AuditContext;
use Clube\Kernel\Entrada\Texto;
use Clube\Kernel\Events\EventDispatcher;
use Clube\Kernel\Http\IpDoCliente;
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
        private readonly IpDoCliente $ipDoCliente,
    ) {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $user = $request->getAttribute('user');
        $nome = is_array($user) ? ($user['nome'] ?? 'desconhecido') : 'anônimo';
        $usuarioId = is_array($user) && isset($user['id']) ? (int) $user['id'] : null;

        $ip = $this->ipDoCliente->de($request);
        $userAgent = Texto::paraRegistro($request->getHeaderLine('User-Agent'), 400) ?: 'desconhecido';

        // Contexto para os eventos de domínio que ocorrerão ao processar a requisição.
        $origem = match (true) {
            $usuarioId === null => AuditContext::VISITANTE,
            $request->getAttribute('por_token') === true => AuditContext::INTEGRACAO,
            default => AuditContext::PESSOA,
        };
        $this->contexto->definir((string) $nome, $usuarioId, $ip, $userAgent, $origem);

        /** @var array{path?:string, opts?:array<string,mixed>, modulo?:?string}|null $rota */
        $rota = $request->getAttribute('route');
        [$operacao, $frase, $tipo] = (($rota['opts'] ?? [])['auditoria'] ?? ['Acesso', null]) + [2 => null];
        $id = ((array) $request->getAttribute('vars'))['id'] ?? null;

        // Quem lê a trilha não pode abrir um link que é de outra pessoa.
        $caminho = (($rota['opts'] ?? [])['endereco_secreto'] ?? false) === true
            ? (string) preg_replace('/\{(\w+):.*?\}(?=\/|$)/', '{$1}', (string) ($rota['path'] ?? ''))
            : Texto::paraRegistro($request->getUri()->getPath(), 400);

        $status = 500; // se algo falhar no caminho, a tentativa também fica registrada
        try {
            $response = $handler->handle($request);
            $status = $response->getStatusCode();

            return $response;
        } finally {
            $this->events->dispatch(new AccessOccurred(
                metodo: $request->getMethod(),
                caminho: $caminho,
                status: $status,
                usuario: (string) $nome,
                ip: $ip,
                navegador: $userAgent,
                usuarioId: $usuarioId,
                modulo: $rota['modulo'] ?? null,
                operacao: $operacao,
                frase: $frase,
                origem: $origem,
                registroTipo: $id !== null ? $tipo : null,
                registroId: $id !== null && $tipo !== null ? (string) $id : null,
            ));
        }
    }
}
