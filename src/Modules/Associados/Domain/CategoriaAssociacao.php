<?php

declare(strict_types=1);

namespace Clube\Modules\Associados\Domain;

/**
 * Categoria de associação (Titular, Familiar, Temporário...). Data-driven:
 * é cadastro, não código.
 */
final class CategoriaAssociacao
{
    public function __construct(
        public readonly ?int $id,
        public readonly string $nome,
        public readonly ?string $descricao = null,
        public readonly bool $ativo = true,
    ) {
    }
}
