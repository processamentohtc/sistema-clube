<?php

declare(strict_types=1);

namespace Clube\Modules\Reservas\Application;

use Clube\Kernel\Events\EventDispatcher;
use Clube\Modules\Associados\Domain\AssociadoRepository;
use Clube\Modules\Quadras\Domain\QuadraExcluida;
use Clube\Modules\Reservas\Domain\QuandoEOnde;
use Clube\Modules\Reservas\Domain\ReservaCancelada;
use Clube\Modules\Reservas\Domain\ReservaRepository;
use Psr\Clock\ClockInterface;

/**
 * Quando uma quadra é excluída, as reservas que ela ainda tinha deixam de valer. Cada uma
 * entra na auditoria com o motivo, e some da agenda de quem reservou.
 */
final class CancelarReservasDaQuadra
{
    public function __construct(
        private readonly ReservaRepository $reservas,
        private readonly AssociadoRepository $associados,
        private readonly EventDispatcher $events,
        private readonly ClockInterface $relogio,
    ) {
    }

    public function __invoke(QuadraExcluida $fato): void
    {
        foreach ($this->reservas->proximasDaQuadra($fato->quadraId, HoraDoClube::agora($this->relogio)) as $reserva) {
            if (!$this->reservas->cancelar((int) $reserva->id())) {
                continue;
            }
            $associadoId = $reserva->associadoId();
            $this->events->dispatch(new ReservaCancelada(
                (int) $reserva->id(),
                QuandoEOnde::de($fato->nome, $reserva->inicio(), $reserva->fim()),
                $associadoId === null ? null : ($this->associados->porId($associadoId)?->nome() ?? 'associado excluído'),
                'A quadra foi excluída.',
            ));
        }
    }
}
