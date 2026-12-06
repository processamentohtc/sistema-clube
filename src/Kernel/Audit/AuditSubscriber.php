<?php

declare(strict_types=1);

namespace Clube\Kernel\Audit;

use Clube\Kernel\Events\EventDispatcher;

/**
 * Liga os eventos do sistema à trilha de auditoria. É registrado pelo
 * núcleo na inicialização — auditoria é obrigatória e automática.
 */
final class AuditSubscriber
{
    public function __construct(private readonly AuditLogger $audit)
    {
    }

    public function subscribe(EventDispatcher $events): void
    {
        $events->listen(AccessOccurred::class, [$this, 'aoAcessar']);
        // TODO(MVP): assinar eventos de domínio (criado/alterado/removido)
        // de cada módulo, gerando a descrição legível correspondente.
    }

    public function aoAcessar(AccessOccurred $evento): void
    {
        // Frase pensada para leigos (conceito do doc 15).
        $frase = sprintf(
            '%s acessou %s %s (status %d) — IP %s · %s',
            $evento->usuario,
            $evento->metodo,
            $evento->caminho,
            $evento->status,
            $evento->ip,
            $evento->navegador,
        );

        $this->audit->registrar($frase, [
            'metodo' => $evento->metodo,
            'caminho' => $evento->caminho,
            'status' => $evento->status,
            'usuario' => $evento->usuario,
            'ip' => $evento->ip,
            'navegador' => $evento->navegador,
        ]);
    }
}
