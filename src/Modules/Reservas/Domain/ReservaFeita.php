<?php

declare(strict_types=1);

namespace Clube\Modules\Reservas\Domain;

use Clube\Kernel\Events\DomainEvent;
use Clube\Kernel\Events\Fato;

/**
 * Fato: um horário foi reservado para um associado, por ele mesmo ou pela equipe.
 */
final readonly class ReservaFeita implements DomainEvent
{
    /**
     * @param string|null $pessoa nome do associado, quando quem reservou foi a equipe
     */
    public function __construct(
        public int $reservaId,
        public string $quandoEOnde,
        public ?string $pessoa = null,
    ) {
    }

    public function descricaoAuditoria(): string
    {
        return $this->pessoa === null
            ? sprintf('Reservou %s.', $this->quandoEOnde)
            : sprintf('Reservou %s para %s.', $this->quandoEOnde, $this->pessoa);
    }

    public function fato(): Fato
    {
        return Fato::sobre('Reservou', 'Reserva', $this->reservaId, $this->quandoEOnde, '/gestao/reservas/' . $this->reservaId);
    }
}
