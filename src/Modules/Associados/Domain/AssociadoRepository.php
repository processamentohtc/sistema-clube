<?php

declare(strict_types=1);

namespace Clube\Modules\Associados\Domain;

/**
 * Contrato de persistência do agregado Associado. A implementação (PDO) vive
 * na Infrastructure; o domínio não sabe de banco.
 */
interface AssociadoRepository
{
    public function salvar(Associado $associado): int;

    public function porId(int $id): ?Associado;

    /**
     * @return list<Associado>
     */
    public function todos(): array;

    public function existeCpf(string $cpf): bool;
}
