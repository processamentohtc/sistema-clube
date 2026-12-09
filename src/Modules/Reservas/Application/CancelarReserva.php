<?php

declare(strict_types=1);

namespace Clube\Modules\Reservas\Application;

use Clube\Kernel\Events\EventDispatcher;
use Clube\Modules\Quadras\Domain\QuadraRepository;
use Clube\Modules\Reservas\Domain\QuandoEOnde;
use Clube\Modules\Reservas\Domain\RegrasDeReservaRepository;
use Clube\Modules\Reservas\Domain\ReservaCancelada;
use Clube\Modules\Reservas\Domain\ReservaRepository;
use Psr\Clock\ClockInterface;

/**
 * Caso de uso: o associado cancela a PRÓPRIA reserva, até o prazo das regras.
 * Depois do prazo, só a secretaria: o horário vago em cima da hora dificilmente é aproveitado.
 */
final class CancelarReserva
{
    public function __construct(
        private readonly ReservaRepository $reservas,
        private readonly QuadraRepository $quadras,
        private readonly RegrasDeReservaRepository $regras,
        private readonly EventDispatcher $events,
        private readonly ClockInterface $relogio,
    ) {
    }

    public function executar(int $reservaId, int $associadoId): void
    {
        $reserva = $this->reservas->porId($reservaId);
        if ($reserva === null || !$reserva->pertenceA($associadoId)) {
            throw new \DomainException('Não encontramos esta reserva na sua conta.');
        }
        if (!$reserva->estaAtiva()) {
            throw new \DomainException('Esta reserva já está cancelada.');
        }
        $agora = HoraDoClube::agora($this->relogio);
        if ($reserva->jaComecou($agora)) {
            throw new \DomainException('Esta reserva já começou.');
        }
        $regras = $this->regras->atuais();
        if ($agora > $regras->cancelaAte($reserva->inicio())) {
            throw new \DomainException(sprintf(
                'Faltam menos de %d %s para começar. Para cancelar agora, fale com a secretaria.',
                $regras->cancelarAteHoras,
                $regras->cancelarAteHoras === 1 ? 'hora' : 'horas',
            ));
        }

        if ($this->reservas->cancelar($reservaId)) {
            $quadra = $this->quadras->porId($reserva->quadraId())?->nome() ?? 'Quadra excluída';
            $this->events->dispatch(new ReservaCancelada($reservaId, QuandoEOnde::de($quadra, $reserva->inicio(), $reserva->fim()), peloAssociado: true));
        }
    }
}
