<?php

declare(strict_types=1);

namespace Clube\Modules\Eventos\Domain;

use Clube\Kernel\Events\DomainEvent;

/**
 * Evento de domínio: um evento foi alterado (inclui mudança de situação, como
 * publicar ou cancelar). Auditado automaticamente.
 */
final readonly class EventoAtualizado implements DomainEvent
{
    public function __construct(
        public int $eventoId,
        public string $titulo,
        public string $situacao,
    ) {
    }

    public function descricaoAuditoria(): string
    {
        return sprintf('Evento "%s" foi alterado (situação: %s).', $this->titulo, $this->situacao);
    }
}
