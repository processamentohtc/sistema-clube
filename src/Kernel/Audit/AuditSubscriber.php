<?php

declare(strict_types=1);

namespace Clube\Kernel\Audit;

use Clube\Kernel\Events\DomainEvent;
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
        // Qualquer evento de domínio (de qualquer módulo) é auditado por aqui,
        // sem o núcleo conhecer o módulo de origem.
        $events->listen(DomainEvent::class, [$this, 'aoEventoDeDominio']);
    }

    public function aoAcessar(AccessOccurred $evento): void
    {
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
            'tipo' => 'acesso',
            'metodo' => $evento->metodo,
            'caminho' => $evento->caminho,
            'status' => $evento->status,
            'usuario' => $evento->usuario,
            'ip' => $evento->ip,
            'navegador' => $evento->navegador,
        ]);
    }

    public function aoEventoDeDominio(DomainEvent $evento): void
    {
        $this->audit->registrar($evento->descricaoAuditoria(), [
            'tipo' => 'dominio',
            'evento' => $evento::class,
        ]);
    }
}
