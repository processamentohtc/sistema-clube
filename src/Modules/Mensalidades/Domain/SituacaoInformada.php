<?php

declare(strict_types=1);

namespace Clube\Modules\Mensalidades\Domain;

/**
 * A resposta da fonte sobre uma pessoa.
 */
final readonly class SituacaoInformada
{
    public function __construct(
        public SituacaoDasMensalidades $situacao,
        public ?\DateTimeImmutable $emAbertoDesde = null,
    ) {
    }
}
