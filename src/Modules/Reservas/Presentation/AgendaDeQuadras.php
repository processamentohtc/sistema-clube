<?php

declare(strict_types=1);

namespace Clube\Modules\Reservas\Presentation;

use Clube\Kernel\Support\DataPorExtenso;
use Clube\Modules\Associados\Domain\AssociadoRepository;
use Clube\Modules\Quadras\Domain\HoraDoDia;
use Clube\Modules\Quadras\Domain\Quadra;
use Clube\Modules\Quadras\Domain\QuadraRepository;
use Clube\Modules\Reservas\Application\HoraDoClube;
use Clube\Modules\Reservas\Domain\RegrasDeReservaRepository;
use Clube\Modules\Reservas\Domain\Reserva;
use Clube\Modules\Reservas\Domain\ReservaRepository;
use Psr\Clock\ClockInterface;

/**
 * Quadras e horários de um dia, montados para as telas do associado e da equipe.
 *
 * @phpstan-type Linha array{inicio:\DateTimeImmutable, fim:\DateTimeImmutable, horario:string, reserva:?Reserva, pessoa:?string, livre:bool, passou:bool}
 */
final class AgendaDeQuadras
{
    /** Dias que a equipe vê de uma vez, a partir de hoje. */
    private const int DIAS_DA_EQUIPE = 8;

    public function __construct(
        private readonly QuadraRepository $quadras,
        private readonly ReservaRepository $reservas,
        private readonly RegrasDeReservaRepository $regras,
        private readonly AssociadoRepository $associados,
        private readonly DataPorExtenso $datas,
        private readonly ClockInterface $relogio,
    ) {
    }

    /**
     * Os dias que o associado pode reservar, para escolher.
     *
     * @return list<array{valor:string, rotulo:string}>
     */
    public function diasDoAssociado(): array
    {
        $hoje = HoraDoClube::hoje($this->relogio);

        return $this->dias($hoje, $this->regras->atuais()->ultimoDia($hoje));
    }

    /**
     * @return list<array{valor:string, rotulo:string}>
     */
    public function diasDaEquipe(\DateTimeImmutable $dia): array
    {
        $hoje = HoraDoClube::hoje($this->relogio);
        $dias = $this->dias($hoje, $hoje->modify(sprintf('+%d days', self::DIAS_DA_EQUIPE - 1)));
        if (!in_array($dia->format('Y-m-d'), array_column($dias, 'valor'), true)) {
            $dias[] = ['valor' => $dia->format('Y-m-d'), 'rotulo' => $this->rotulo($dia, $hoje)];
        }

        return $dias;
    }

    /**
     * O dia pedido, se o associado puder reservar nele; senão, hoje.
     */
    public function diaDoAssociado(?\DateTimeImmutable $pedido): \DateTimeImmutable
    {
        $hoje = HoraDoClube::hoje($this->relogio);
        if ($pedido === null || $pedido < $hoje || $pedido > $this->regras->atuais()->ultimoDia($hoje)) {
            return $hoje;
        }

        return $pedido;
    }

    /**
     * Para o associado: só as quadras que recebem reservas e só os horários livres que ainda não passaram
     * nem cruzam com uma reserva dele.
     *
     * @param list<Reserva> $minhas
     * @return list<array{quadra:Quadra, horarios:list<array{inicio:\DateTimeImmutable, horario:string}>}>
     */
    public function livres(\DateTimeImmutable $dia, array $minhas = []): array
    {
        $quadras = [];
        foreach ($this->doDia($dia, false) as ['quadra' => $quadra, 'linhas' => $linhas]) {
            if (!$quadra->aceitaReservas()) {
                continue;
            }
            $livres = array_values(array_filter($linhas, static function (array $l) use ($minhas): bool {
                foreach ($minhas as $minha) {
                    if ($minha->ocupa($l['inicio'], $l['fim'])) {
                        return false;
                    }
                }

                return $l['livre'] && !$l['passou'];
            }));
            $quadras[] = [
                'quadra' => $quadra,
                'horarios' => array_map(static fn (array $l): array => ['inicio' => $l['inicio'], 'horario' => HoraDoDia::de($l['inicio'])->rotulo()], $livres),
            ];
        }

        return $quadras;
    }

    /**
     * Para a equipe: cada quadra com as reservas, os bloqueios e os horários livres do dia.
     *
     * @return list<array{quadra:Quadra, linhas:list<Linha>}>
     */
    public function doDia(\DateTimeImmutable $dia, bool $comNomes = true): array
    {
        $dia = $dia->setTime(0, 0);
        $agora = HoraDoClube::agora($this->relogio);
        $todas = $this->reservas->ativasEntre($dia, $dia->modify('+1 day'));
        $nomes = $comNomes ? $this->nomes($todas) : [];

        $agenda = [];
        foreach ($this->quadras->todas() as $quadra) {
            $daQuadra = array_values(array_filter($todas, static fn (Reserva $r): bool => $r->quadraId() === $quadra->id()));
            $linhas = [];
            foreach ($daQuadra as $reserva) {
                $id = $reserva->associadoId();
                $linhas[] = $this->linha($reserva->inicio(), $reserva->fim(), $agora, $reserva, $id === null ? null : ($nomes[$id] ?? null));
            }
            foreach ($quadra->horarios() as $hora) {
                $inicio = $hora->em($dia);
                $fim = $inicio->modify(sprintf('+%d minutes', $quadra->duracao()));
                $ocupado = array_filter($daQuadra, static fn (Reserva $r): bool => $r->ocupa($inicio, $fim));
                if ($ocupado === []) {
                    $linhas[] = $this->linha($inicio, $fim, $agora);
                }
            }
            usort($linhas, static fn (array $a, array $b): int => $a['inicio'] <=> $b['inicio']);
            $agenda[] = ['quadra' => $quadra, 'linhas' => $linhas];
        }

        return $agenda;
    }

    /**
     * "quinta, 10 de dezembro, das 8h às 9h".
     */
    public function quando(Reserva $reserva): string
    {
        return sprintf('%s, %s', $this->datas->dia($reserva->inicio()), $this->horario($reserva->inicio(), $reserva->fim()));
    }

    public function horario(\DateTimeImmutable $inicio, \DateTimeImmutable $fim): string
    {
        $ate = $fim->format('Y-m-d') === $inicio->format('Y-m-d') ? HoraDoDia::de($fim)->rotulo() : '24h';

        return sprintf('das %s às %s', HoraDoDia::de($inicio)->rotulo(), $ate);
    }

    /**
     * @return Linha
     */
    private function linha(\DateTimeImmutable $inicio, \DateTimeImmutable $fim, \DateTimeImmutable $agora, ?Reserva $reserva = null, ?string $pessoa = null): array
    {
        return [
            'inicio' => $inicio,
            'fim' => $fim,
            'horario' => $this->horario($inicio, $fim),
            'reserva' => $reserva,
            'pessoa' => $pessoa,
            'livre' => $reserva === null,
            'passou' => $inicio <= $agora,
        ];
    }

    /**
     * @param list<Reserva> $reservas
     * @return array<int,string>
     */
    private function nomes(array $reservas): array
    {
        $ids = array_values(array_unique(array_filter(array_map(static fn (Reserva $r): ?int => $r->associadoId(), $reservas))));
        $nomes = [];
        foreach ($this->associados->porIds($ids) as $associado) {
            $nomes[(int) $associado->id()] = $associado->nome();
        }

        return $nomes;
    }

    /**
     * @return list<array{valor:string, rotulo:string}>
     */
    private function dias(\DateTimeImmutable $de, \DateTimeImmutable $ate): array
    {
        $dias = [];
        for ($dia = $de; $dia <= $ate; $dia = $dia->modify('+1 day')) {
            $dias[] = ['valor' => $dia->format('Y-m-d'), 'rotulo' => $this->rotulo($dia, $de)];
        }

        return $dias;
    }

    private function rotulo(\DateTimeImmutable $dia, \DateTimeImmutable $hoje): string
    {
        $diferenca = (int) $hoje->diff($dia)->format('%r%a');

        return match ($diferenca) {
            0 => 'Hoje',
            1 => 'Amanhã',
            default => mb_substr(['dom', 'seg', 'ter', 'qua', 'qui', 'sex', 'sáb'][(int) $dia->format('w')], 0, 3) . ', ' . $dia->format('j'),
        };
    }
}
