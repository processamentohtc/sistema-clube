<?php

declare(strict_types=1);

namespace Clube\Modules\Associados\Domain;

/**
 * Dependente vinculado a um titular (familiar).
 */
final class Dependente
{
    public function __construct(
        public readonly ?int $id,
        public readonly string $nome,
        public readonly ?string $parentesco = null,
        public readonly ?string $nascimento = null,
    ) {
    }
}
