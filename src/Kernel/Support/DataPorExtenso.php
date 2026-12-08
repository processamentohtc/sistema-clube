<?php

declare(strict_types=1);

namespace Clube\Kernel\Support;

use Psr\Clock\ClockInterface;

/**
 * Datas como as pessoas falam: "quinta, 7 de janeiro, às 9h". Nas telas, os filtros
 * |quando (dia e hora) e |dia. Para colunas e dados técnicos, continue com |date.
 */
final class DataPorExtenso
{
    private const array DIAS = ['domingo', 'segunda', 'terça', 'quarta', 'quinta', 'sexta', 'sábado'];
    private const array MESES = [
        1 => 'janeiro', 'fevereiro', 'março', 'abril', 'maio', 'junho',
        'julho', 'agosto', 'setembro', 'outubro', 'novembro', 'dezembro',
    ];

    public function __construct(private readonly ClockInterface $relogio)
    {
    }

    public function dia(\DateTimeInterface $data): string
    {
        $data = $this->naHoraDoClube($data);
        $numero = $data->format('j');
        $anoAtual = $this->naHoraDoClube($this->relogio->now())->format('Y');

        return sprintf(
            '%s, %s de %s%s',
            self::DIAS[(int) $data->format('w')],
            $numero === '1' ? '1º' : $numero,
            self::MESES[(int) $data->format('n')],
            $data->format('Y') === $anoAtual ? '' : ' de ' . $data->format('Y'),
        );
    }

    public function quando(\DateTimeInterface $data): string
    {
        $hora = $this->naHoraDoClube($data);
        $minutos = $hora->format('i');

        return sprintf(
            "%s, %s\u{a0}%sh%s", // espaço que não quebra a linha
            $this->dia($data),
            in_array($hora->format('G'), ['0', '1'], true) ? 'à' : 'às',
            $hora->format('G'),
            $minutos === '00' ? '' : $minutos,
        );
    }

    private function naHoraDoClube(\DateTimeInterface $data): \DateTimeImmutable
    {
        return \DateTimeImmutable::createFromInterface($data)
            ->setTimezone(new \DateTimeZone(date_default_timezone_get()));
    }
}
