<?php

declare(strict_types=1);

namespace Clube\Kernel\Database;

/**
 * Momentos registrados pelo sistema (cadastro, pagamento, exclusão...): no banco,
 * sempre em UTC e sem fuso. Horário digitado por pessoa (início de evento) não
 * passa por aqui: é gravado como foi digitado, na hora do clube.
 */
final class Carimbo
{
    private const string FORMATO = 'Y-m-d H:i:s';

    public static function gravar(\DateTimeImmutable $momento): string
    {
        return $momento->setTimezone(new \DateTimeZone('UTC'))->format(self::FORMATO);
    }

    public static function gravarOpcional(?\DateTimeImmutable $momento): ?string
    {
        return $momento === null ? null : self::gravar($momento);
    }

    /**
     * @param mixed $valor coluna lida do banco
     */
    public static function ler(mixed $valor): ?\DateTimeImmutable
    {
        return $valor === null ? null : new \DateTimeImmutable((string) $valor, new \DateTimeZone('UTC'));
    }
}
