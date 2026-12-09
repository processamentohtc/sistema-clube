<?php

declare(strict_types=1);

namespace Clube\Modules\Reservas\Application;

use Clube\Kernel\Database\Transacao;
use Clube\Kernel\Events\EventDispatcher;
use Clube\Modules\Quadras\Domain\HoraDoDia;
use Clube\Modules\Quadras\Domain\QuadraRepository;
use Clube\Modules\Reservas\Domain\QuandoEOnde;
use Clube\Modules\Reservas\Domain\RegrasDeReservaRepository;
use Clube\Modules\Reservas\Domain\Reserva;
use Clube\Modules\Reservas\Domain\ReservaFeita;
use Clube\Modules\Reservas\Domain\ReservaRepository;
use Psr\Clock\ClockInterface;

/**
 * Caso de uso: reservar um horário de uma quadra para um associado. Ele mesmo, pelo portal,
 * ou a equipe, por quem ligou ou veio à secretaria: as regras são as mesmas.
 *
 * Regras: a quadra recebe reservas e começa uma reserva naquele horário; o horário ainda não
 * passou e está dentro da antecedência; o associado não passa do limite de reservas nem
 * está em outra quadra na mesma hora; ninguém ocupou o horário antes (o banco garante).
 */
final class ReservarHorario
{
    public function __construct(
        private readonly ReservaRepository $reservas,
        private readonly QuadraRepository $quadras,
        private readonly RegrasDeReservaRepository $regras,
        private readonly Transacao $transacao,
        private readonly EventDispatcher $events,
        private readonly ClockInterface $relogio,
    ) {
    }

    /**
     * @param \DateTimeImmutable $inicio na hora do clube
     * @param string|null $pessoa nome do associado, quando quem reserva é a equipe
     */
    public function executar(int $quadraId, \DateTimeImmutable $inicio, int $associadoId, ?string $pessoa = null): int
    {
        $quadra = $this->quadras->porId($quadraId) ?? throw new \DomainException('Não encontramos esta quadra.');
        if (!$quadra->aceitaReservas()) {
            throw new \DomainException(sprintf('%s não está recebendo reservas no momento.', $quadra->nome()));
        }
        if ($inicio->format('s') !== '00' || !$quadra->comecaAs(HoraDoDia::de($inicio))) {
            throw new \DomainException('Escolha um dos horários da quadra.');
        }

        $agora = HoraDoClube::agora($this->relogio);
        if ($inicio <= $agora) {
            throw new \DomainException('Este horário já passou. Escolha outro, por favor.');
        }
        $regras = $this->regras->atuais();
        if ($inicio >= $regras->ultimoDia($agora)->modify('+1 day')) {
            throw new \DomainException(sprintf(
                'As reservas abrem com até %d %s de antecedência.',
                $regras->diasDeAntecedencia,
                $regras->diasDeAntecedencia === 1 ? 'dia' : 'dias',
            ));
        }

        $fim = $inicio->modify(sprintf('+%d minutes', $quadra->duracao()));
        $reserva = new Reserva(null, $quadraId, $inicio, $fim, $associadoId, feitaPelaEquipe: $pessoa !== null);

        $id = $this->transacao->executar(function () use ($reserva, $associadoId, $agora, $regras, $pessoa): int {
            $minhas = $this->reservas->proximasDoAssociado($associadoId, $agora);
            if (count($minhas) >= $regras->reservasPorAssociado) {
                throw new \DomainException(sprintf(
                    '%s %d %s marcadas, o máximo permitido. %s',
                    $pessoa === null ? 'Você já tem' : $pessoa . ' já tem',
                    count($minhas),
                    count($minhas) === 1 ? 'reserva' : 'reservas',
                    $pessoa === null ? 'Depois de jogar ou de cancelar uma, você pode reservar de novo.' : 'Cancele uma delas antes.',
                ));
            }
            foreach ($minhas as $outra) {
                if ($outra->ocupa($reserva->inicio(), $reserva->fim())) {
                    throw new \DomainException($pessoa === null ? 'Você já tem uma reserva neste horário.' : $pessoa . ' já tem uma reserva neste horário.');
                }
            }

            return $this->reservas->reservar($reserva);
        });

        $this->events->dispatch(new ReservaFeita($id, QuandoEOnde::de($quadra->nome(), $inicio, $fim), $pessoa));

        return $id;
    }
}
