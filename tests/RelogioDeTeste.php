<?php

declare(strict_types=1);

namespace Clube\Tests;

use Psr\Clock\ClockInterface;

/**
 * Relógio parado, que só anda quando o teste manda. O horário inicial é em UTC.
 */
final class RelogioDeTeste implements ClockInterface
{
    private \DateTimeImmutable $agora;

    public function __construct(string $inicio)
    {
        $this->agora = new \DateTimeImmutable($inicio, new \DateTimeZone('UTC'));
    }

    public function now(): \DateTimeImmutable
    {
        return $this->agora;
    }

    public function avancar(int $segundos): void
    {
        $this->agora = $this->agora->modify("+{$segundos} seconds");
    }
}
