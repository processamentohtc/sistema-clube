<?php

declare(strict_types=1);

namespace Clube\Modules\Identidade\Application;

/**
 * Onde a entrada parou depois de uma tentativa.
 */
final readonly class PassoDoAcesso
{
    private function __construct(
        public SituacaoDoAcesso $situacao,
        public int $aguardarSegundos = 0,
    ) {
    }

    public static function de(SituacaoDoAcesso $situacao): self
    {
        return new self($situacao);
    }

    public static function bloqueado(int $segundos): self
    {
        return new self(SituacaoDoAcesso::Bloqueado, $segundos);
    }
}
