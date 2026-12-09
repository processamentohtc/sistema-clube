<?php

declare(strict_types=1);

namespace Clube\Modules\Reservas\Presentation;

use Clube\Kernel\Support\Destaque;
use Clube\Modules\Quadras\Domain\QuadraRepository;
use Clube\Modules\Reservas\Application\HoraDoClube;
use Clube\Modules\Reservas\Domain\ReservaRepository;
use Psr\Clock\ClockInterface;

/**
 * As reservas de um associado para outras telas: o início do portal e a cópia dos dados dele.
 */
final class ReservasDoAssociado
{
    public function __construct(
        private readonly ReservaRepository $reservas,
        private readonly QuadraRepository $quadras,
        private readonly AgendaDeQuadras $agenda,
        private readonly ClockInterface $relogio,
    ) {
    }

    /**
     * @return list<Destaque>
     */
    public function destaques(int $associadoId): array
    {
        $destaques = [];
        foreach ($this->reservas->proximasDoAssociado($associadoId, HoraDoClube::agora($this->relogio)) as $reserva) {
            $destaques[] = new Destaque(
                titulo: $this->quadras->porId($reserva->quadraId())?->nome() ?? 'Quadra',
                texto: $this->agenda->quando($reserva),
                endereco: '/portal/reservas/' . $reserva->id(),
                ordem: 40,
                situacao: 'Quadra reservada',
                tipo: 'certo',
            );
        }

        return $destaques;
    }

    /**
     * @return list<array<string,?string>>
     */
    public function paraCopia(int $associadoId): array
    {
        $copia = [];
        foreach ($this->reservas->doAssociado($associadoId) as $reserva) {
            $copia[] = [
                'quadra' => $this->quadras->porId($reserva->quadraId())?->nome() ?? 'quadra excluída',
                'inicio' => $reserva->inicio()->format(DATE_ATOM),
                'fim' => $reserva->fim()->format(DATE_ATOM),
                'feita_pela_equipe' => $reserva->feitaPelaEquipe() ? 'sim' : 'não',
                'cancelada_em' => $reserva->canceladaEm()?->format(DATE_ATOM),
            ];
        }

        return $copia;
    }
}
