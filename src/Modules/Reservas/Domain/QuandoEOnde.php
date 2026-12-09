<?php

declare(strict_types=1);

namespace Clube\Modules\Reservas\Domain;

use Clube\Modules\Quadras\Domain\HoraDoDia;

/**
 * Como uma reserva aparece na auditoria: "Quadra 1, 10/12/2026, das 8h às 9h".
 */
final class QuandoEOnde
{
    public static function de(string $quadra, \DateTimeImmutable $inicio, \DateTimeImmutable $fim): string
    {
        return sprintf('%s, %s, das %s às %s', $quadra, $inicio->format('d/m/Y'), HoraDoDia::de($inicio)->rotulo(), self::hora($inicio, $fim));
    }

    private static function hora(\DateTimeImmutable $inicio, \DateTimeImmutable $fim): string
    {
        return $fim->format('Y-m-d') === $inicio->format('Y-m-d') ? HoraDoDia::de($fim)->rotulo() : '24h';
    }
}
