<?php

declare(strict_types=1);

namespace Clube\Modules\Reservas\Application;

use Clube\Kernel\Events\EventDispatcher;
use Clube\Modules\Quadras\Domain\HoraDoDia;
use Clube\Modules\Quadras\Domain\QuadraRepository;
use Clube\Modules\Reservas\Domain\HorarioBloqueado;
use Clube\Modules\Reservas\Domain\QuandoEOnde;
use Clube\Modules\Reservas\Domain\Reserva;
use Clube\Modules\Reservas\Domain\ReservaRepository;
use Psr\Clock\ClockInterface;

/**
 * Caso de uso: a equipe tira um intervalo de uma quadra das reservas (aula, torneio,
 * manutenção). Não passa por cima de reservas: elas precisam ser canceladas antes, com motivo.
 */
final class BloquearHorario
{
    public function __construct(
        private readonly ReservaRepository $reservas,
        private readonly QuadraRepository $quadras,
        private readonly EventDispatcher $events,
        private readonly ClockInterface $relogio,
    ) {
    }

    public function executar(int $quadraId, \DateTimeImmutable $dia, HoraDoDia $de, HoraDoDia $ate, string $motivo): int
    {
        $quadra = $this->quadras->porId($quadraId) ?? throw new \DomainException('Não encontramos esta quadra.');
        if ($ate->minutos <= $de->minutos) {
            throw new \DomainException('O fim do bloqueio precisa ser depois do início.');
        }
        $inicio = $de->em($dia);
        $fim = $ate->em($dia);
        if ($fim <= HoraDoClube::agora($this->relogio)) {
            throw new \DomainException('Este horário já passou.');
        }

        $reservas = array_filter($this->reservas->ativasEntre($inicio, $fim, $quadraId), static fn (Reserva $r): bool => !$r->ehBloqueio());
        if ($reservas !== []) {
            throw new \DomainException(sprintf(
                'Há %s neste intervalo (%s). Cancele antes, para que o sistema registre o motivo.',
                count($reservas) === 1 ? 'uma reserva' : count($reservas) . ' reservas',
                implode(', ', array_map(static fn (Reserva $r): string => HoraDoDia::de($r->inicio())->rotulo(), $reservas)),
            ));
        }

        $id = $this->reservas->reservar(Reserva::bloqueio($quadraId, $inicio, $fim, $motivo));
        $this->events->dispatch(new HorarioBloqueado($id, QuandoEOnde::de($quadra->nome(), $inicio, $fim), trim($motivo)));

        return $id;
    }
}
