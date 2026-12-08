<?php

declare(strict_types=1);

namespace Clube\Modules\Eventos\Domain;

use Clube\Kernel\Events\DomainEvent;
use Clube\Kernel\Events\Fato;

/**
 * Fato: o clube cancelou um evento.
 */
final readonly class EventoCancelado implements DomainEvent
{
    public function __construct(
        public int $eventoId,
        public string $titulo,
        public string $situacaoAnterior,
        public string $justificativa,
    ) {
    }

    public function descricaoAuditoria(): string
    {
        return sprintf('Evento "%s" foi cancelado.', $this->titulo);
    }

    public function fato(): Fato
    {
        return Fato::sobre('Cancelou', 'Evento', $this->eventoId, $this->titulo, '/gestao/eventos/' . $this->eventoId)
            ->mudando(['Situação' => $this->situacaoAnterior], ['Situação' => SituacaoEvento::Cancelado->rotulo()])
            ->porque($this->justificativa)
            ->sensivel();
    }
}
