<?php

declare(strict_types=1);

namespace Clube\Kernel\Audit;

use Clube\Kernel\Events\DomainEvent;
use Clube\Kernel\Events\EventDispatcher;

/**
 * Liga os eventos do sistema à trilha de auditoria (banco separado). É
 * registrado pelo núcleo na inicialização — auditoria é obrigatória e
 * automática: nenhum módulo precisa "lembrar" de auditar.
 */
final class AuditSubscriber
{
    public function __construct(private readonly AuditStore $store)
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
        $this->store->registrarAcesso($evento);
    }

    public function aoEventoDeDominio(DomainEvent $evento): void
    {
        $this->store->registrarEventoDeDominio($evento);
    }
}
