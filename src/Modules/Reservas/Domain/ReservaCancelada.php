<?php

declare(strict_types=1);

namespace Clube\Modules\Reservas\Domain;

use Clube\Kernel\Events\DomainEvent;
use Clube\Kernel\Events\Fato;

/**
 * Fato: uma reserva foi cancelada ou um bloqueio desfeito. Sensível: alguém perdeu o horário.
 */
final readonly class ReservaCancelada implements DomainEvent
{
    /**
     * @param string|null $pessoa quando quem cancelou foi a equipe: de quem era a reserva
     * @param string|null $justificativa por que a equipe cancelou
     */
    public function __construct(
        public int $reservaId,
        public string $quandoEOnde,
        public ?string $pessoa = null,
        public ?string $justificativa = null,
        public bool $peloAssociado = false,
    ) {
    }

    public function descricaoAuditoria(): string
    {
        if ($this->peloAssociado) {
            return sprintf('Cancelou a própria reserva de %s.', $this->quandoEOnde);
        }

        return $this->pessoa === null
            ? sprintf('Liberou o horário bloqueado de %s.', $this->quandoEOnde)
            : sprintf('Cancelou a reserva de %s, de %s.', $this->pessoa, $this->quandoEOnde);
    }

    public function fato(): Fato
    {
        $fato = Fato::sobre('Cancelou', 'Reserva', $this->reservaId, $this->quandoEOnde, '/gestao/reservas/' . $this->reservaId)->sensivel();

        return $this->justificativa === null ? $fato : $fato->porque($this->justificativa);
    }
}
