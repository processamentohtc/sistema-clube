<?php

declare(strict_types=1);

namespace Clube\Modules\Reservas\Application;

use Clube\Kernel\Events\EventDispatcher;
use Clube\Modules\Associados\Domain\AssociadoRepository;
use Clube\Modules\Quadras\Domain\QuadraRepository;
use Clube\Modules\Reservas\Domain\QuandoEOnde;
use Clube\Modules\Reservas\Domain\ReservaCancelada;
use Clube\Modules\Reservas\Domain\ReservaRepository;
use Psr\Clock\ClockInterface;

/**
 * Caso de uso: a equipe cancela uma reserva ou libera um horário bloqueado, a qualquer
 * momento antes de terminar. Exige o motivo, que fica na auditoria.
 */
final class CancelarPelaEquipe
{
    public function __construct(
        private readonly ReservaRepository $reservas,
        private readonly QuadraRepository $quadras,
        private readonly AssociadoRepository $associados,
        private readonly EventDispatcher $events,
        private readonly ClockInterface $relogio,
    ) {
    }

    public function executar(int $reservaId, string $justificativa): void
    {
        $reserva = $this->reservas->porId($reservaId) ?? throw new \DomainException('Não encontramos esta reserva.');
        if (!$reserva->estaAtiva()) {
            throw new \DomainException('Esta reserva já está cancelada.');
        }
        if ($reserva->jaTerminou(HoraDoClube::agora($this->relogio))) {
            throw new \DomainException('Esta reserva já terminou.');
        }

        if ($this->reservas->cancelar($reservaId)) {
            $quadra = $this->quadras->porId($reserva->quadraId())?->nome() ?? 'Quadra excluída';
            $associadoId = $reserva->associadoId();
            $pessoa = $associadoId === null ? null : ($this->associados->porId($associadoId)?->nome() ?? 'associado excluído');
            $this->events->dispatch(new ReservaCancelada(
                $reservaId,
                QuandoEOnde::de($quadra, $reserva->inicio(), $reserva->fim()),
                $pessoa,
                $justificativa,
            ));
        }
    }
}
