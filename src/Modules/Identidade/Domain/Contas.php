<?php

declare(strict_types=1);

namespace Clube\Modules\Identidade\Domain;

/**
 * O que a identidade precisa saber das contas. Conta inativa é tratada como inexistente.
 */
interface Contas
{
    public function idPorEmail(string $email): ?int;

    public function nome(int $usuarioId): ?string;

    public function email(int $usuarioId): ?string;

    /**
     * @return list<string> nomes dos papéis da pessoa
     */
    public function papeis(int $usuarioId): array;
}
