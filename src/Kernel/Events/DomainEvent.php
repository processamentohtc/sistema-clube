<?php

declare(strict_types=1);

namespace Clube\Kernel\Events;

/**
 * Marcador de evento de domínio. Todo fato de negócio relevante implementa
 * esta interface — e a auditoria o registra automaticamente, usando a
 * descrição legível, sem o núcleo conhecer o módulo de origem.
 */
interface DomainEvent
{
    /**
     * Frase legível para humanos (ver doc 15), ex.:
     * "Associado Carlos Andrade (CPF 123...) foi cadastrado."
     */
    public function descricaoAuditoria(): string;
}
