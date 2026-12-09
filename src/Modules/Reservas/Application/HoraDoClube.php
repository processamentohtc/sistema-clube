<?php

declare(strict_types=1);

namespace Clube\Modules\Reservas\Application;

use Psr\Clock\ClockInterface;

/**
 * As reservas são marcadas na hora do clube; o relógio do sistema conta em UTC.
 */
final class HoraDoClube
{
    public static function agora(ClockInterface $relogio): \DateTimeImmutable
    {
        return $relogio->now()->setTimezone(new \DateTimeZone(date_default_timezone_get()));
    }

    public static function hoje(ClockInterface $relogio): \DateTimeImmutable
    {
        return self::agora($relogio)->setTime(0, 0);
    }
}
