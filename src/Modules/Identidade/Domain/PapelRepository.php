<?php

declare(strict_types=1);

namespace Clube\Modules\Identidade\Domain;

/**
 * Os papéis que se dão às pessoas. O de administrador não aparece aqui: ele pode tudo e tem
 * caminho próprio.
 */
interface PapelRepository
{
    /**
     * @return list<PapelDeAcesso> em ordem alfabética
     */
    public function todos(): array;

    public function porId(int $id): ?PapelDeAcesso;

    public function salvar(PapelDeAcesso $papel): int;

    public function excluir(int $id): void;

    public function nomeEmUso(string $nome, ?int $exceto = null): bool;

    /**
     * Quantas contas têm o papel.
     */
    public function emUsoPor(int $id): int;

    /**
     * @return list<string> o que a pessoa pode, somando os papéis dela
     */
    public function permissoesDe(int $usuarioId): array;
}
