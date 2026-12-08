<?php

declare(strict_types=1);

namespace Clube\Kernel\Support;

use Psr\Clock\ClockInterface;

/**
 * A hora do sistema (PSR-20). Os testes usam um relógio parado no lugar deste.
 */
final class Relogio implements ClockInterface
{
    public function now(): \DateTimeImmutable
    {
        return new \DateTimeImmutable('now');
    }
}
