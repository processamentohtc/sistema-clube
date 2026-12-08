<?php

declare(strict_types=1);

namespace Clube\Kernel\Events;

/**
 * Um fato de negócio. Todo fato entra na auditoria sozinho (ADR 0015), sem o núcleo
 * conhecer o módulo de origem.
 */
interface DomainEvent
{
    /**
     * Frase que um leigo entende: "Associado Carlos Andrade teve o cadastro alterado." Sem
     * senha, código ou CPF completo.
     */
    public function descricaoAuditoria(): string;

    /**
     * Que ação foi, sobre qual registro e o que mudou.
     */
    public function fato(): Fato;
}
