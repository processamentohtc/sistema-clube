<?php

declare(strict_types=1);

namespace Clube\Modules\Inscricoes\Domain;

use Clube\Kernel\Events\DomainEvent;

/**
 * Evento de domínio: uma inscrição pendente foi confirmada (taxa paga).
 */
final readonly class InscricaoConfirmada implements DomainEvent
{
    public function __construct(
        public int $inscricaoId,
        public int $eventoId,
        public string $eventoTitulo,
    ) {
    }

    public function descricaoAuditoria(): string
    {
        return sprintf('Inscrição no evento "%s" foi confirmada.', $this->eventoTitulo);
    }
}
