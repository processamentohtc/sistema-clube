<?php

declare(strict_types=1);

namespace Clube\Modules\Reservas\Domain;

use Clube\Kernel\Events\DomainEvent;
use Clube\Kernel\Events\Fato;

/**
 * Fato: a equipe bloqueou um horário de uma quadra (aula, torneio, manutenção).
 */
final readonly class HorarioBloqueado implements DomainEvent
{
    public function __construct(
        public int $reservaId,
        public string $quandoEOnde,
        public string $motivo,
    ) {
    }

    public function descricaoAuditoria(): string
    {
        return sprintf('Bloqueou %s: %s.', $this->quandoEOnde, $this->motivo);
    }

    public function fato(): Fato
    {
        return Fato::sobre('Bloqueou', 'Reserva', $this->reservaId, $this->quandoEOnde, '/gestao/reservas/' . $this->reservaId)
            ->mudando([], ['Motivo' => $this->motivo]);
    }
}
