<?php

declare(strict_types=1);

namespace Clube\Modules\Quadras\Domain;

/**
 * Uma hora do relógio, em passos de meia hora: 7h, 7h30, 22h. "24h" é o fim do dia.
 *
 * Aceita o que as pessoas escrevem: "7", "7h", "07:00", "7h30", "7:30".
 */
final readonly class HoraDoDia
{
    public const int PASSO = 30;
    public const int FIM_DO_DIA = 24 * 60;

    private function __construct(public int $minutos)
    {
    }

    public static function deTexto(string $texto): self
    {
        $texto = mb_strtolower(trim($texto));
        if (preg_match('/^(\d{1,2})(?:\s*(?:h|:)\s*(\d{2})?)?\s*h?$/D', $texto, $partes) !== 1) {
            throw new \InvalidArgumentException('Escreva a hora assim: 7h, 7h30 ou 07:30.');
        }

        return self::deMinutos((int) $partes[1] * 60 + (int) ($partes[2] ?? 0));
    }

    public static function deMinutos(int $minutos): self
    {
        if ($minutos < 0 || $minutos > self::FIM_DO_DIA) {
            throw new \InvalidArgumentException('A hora precisa estar entre 0h e 24h.');
        }
        if ($minutos % self::PASSO !== 0) {
            throw new \InvalidArgumentException('Use horas cheias ou meias horas, como 7h ou 7h30.');
        }

        return new self($minutos);
    }

    public static function de(\DateTimeInterface $momento): self
    {
        return self::deMinutos((int) $momento->format('G') * 60 + (int) $momento->format('i'));
    }

    /**
     * Para os campos e o banco: "07:30".
     */
    public function texto(): string
    {
        return sprintf('%02d:%02d', intdiv($this->minutos, 60), $this->minutos % 60);
    }

    /**
     * Como se lê: "7h", "7h30".
     */
    public function rotulo(): string
    {
        $minutos = $this->minutos % 60;

        return intdiv($this->minutos, 60) . 'h' . ($minutos === 0 ? '' : sprintf('%02d', $minutos));
    }

    /**
     * Este horário naquele dia.
     */
    public function em(\DateTimeImmutable $dia): \DateTimeImmutable
    {
        return $dia->setTime(0, 0)->modify(sprintf('+%d minutes', $this->minutos));
    }

    public function mais(int $minutos): self
    {
        return self::deMinutos($this->minutos + $minutos);
    }
}
