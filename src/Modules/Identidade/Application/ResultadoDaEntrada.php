<?php

declare(strict_types=1);

namespace Clube\Modules\Identidade\Application;

final readonly class ResultadoDaEntrada
{
    private function __construct(
        public bool $aceita,
        public int $aguardarSegundos = 0,
    ) {
    }

    public static function aceita(): self
    {
        return new self(true);
    }

    public static function recusada(): self
    {
        return new self(false);
    }

    public static function bloqueada(int $segundos): self
    {
        return new self(false, $segundos);
    }
}
