<?php

declare(strict_types=1);

namespace Clube\Modules\Eventos\Domain;

use Clube\Kernel\Events\DomainEvent;
use Clube\Kernel\Events\Fato;

/**
 * Evento de domínio: um evento foi criado. A auditoria o registra
 * automaticamente (via DomainEvent).
 */
final readonly class EventoCriado implements DomainEvent
{
    public function __construct(
        public int $eventoId,
        public string $titulo,
    ) {
    }

    public function descricaoAuditoria(): string
    {
        return sprintf('Evento "%s" foi criado.', $this->titulo);
    }

    public function fato(): Fato
    {
        return Fato::sobre('Criou', 'Evento', $this->eventoId, $this->titulo, '/gestao/eventos/' . $this->eventoId);
    }
}
