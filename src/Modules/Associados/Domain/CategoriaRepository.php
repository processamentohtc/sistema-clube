<?php

declare(strict_types=1);

namespace Clube\Modules\Associados\Domain;

interface CategoriaRepository
{
    /**
     * @return list<CategoriaAssociacao>
     */
    public function ativas(): array;

    public function porId(int $id): ?CategoriaAssociacao;
}
