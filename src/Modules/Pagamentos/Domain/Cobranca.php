<?php

declare(strict_types=1);

namespace Clube\Modules\Pagamentos\Domain;

/**
 * O que o provedor devolve ao abrir uma cobrança: a identificação dele e a
 * página para onde levar a pessoa.
 */
final readonly class Cobranca
{
    public function __construct(
        public string $idExterno,
        public string $urlPagamento,
    ) {
    }
}
