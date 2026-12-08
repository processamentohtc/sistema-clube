<?php

declare(strict_types=1);

namespace Clube\Modules\Eventos\Domain;

use Clube\Kernel\Events\DomainEvent;
use Clube\Kernel\Events\Fato;

/**
 * Evento de domínio: um evento foi excluído (exclusão lógica). Auditado
 * automaticamente — exclusões são sensíveis (doc 15 §5).
 */
final readonly class EventoExcluido implements DomainEvent
{
    public function __construct(
        public int $eventoId,
        public string $titulo,
        public string $justificativa,
    ) {
    }

    public function descricaoAuditoria(): string
    {
        return sprintf('Evento "%s" foi excluído.', $this->titulo);
    }

    public function fato(): Fato
    {
        return Fato::sobre('Excluiu', 'Evento', $this->eventoId, $this->titulo)->porque($this->justificativa)->sensivel();
    }
}
