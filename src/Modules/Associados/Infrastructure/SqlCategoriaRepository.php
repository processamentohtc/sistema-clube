<?php

declare(strict_types=1);

namespace Clube\Modules\Associados\Infrastructure;

use Clube\Kernel\Database\Connection;
use Clube\Modules\Associados\Domain\CategoriaAssociacao;
use Clube\Modules\Associados\Domain\CategoriaRepository;

final class SqlCategoriaRepository implements CategoriaRepository
{
    public function __construct(private readonly Connection $connection)
    {
    }

    public function ativas(): array
    {
        $rows = $this->connection->db()
            ->fetchAllAssociative('SELECT * FROM categorias_associacao WHERE ativo = TRUE ORDER BY nome');

        return array_map(fn (array $row): CategoriaAssociacao => $this->hidratar($row), $rows);
    }

    public function porId(int $id): ?CategoriaAssociacao
    {
        $row = $this->connection->db()->fetchAssociative('SELECT * FROM categorias_associacao WHERE id = ?', [$id]);

        return $row === false ? null : $this->hidratar($row);
    }

    /**
     * @param array<string,mixed> $row
     */
    private function hidratar(array $row): CategoriaAssociacao
    {
        return new CategoriaAssociacao(
            id: (int) $row['id'],
            nome: (string) $row['nome'],
            descricao: $row['descricao'] !== null ? (string) $row['descricao'] : null,
            ativo: (bool) $row['ativo'],
        );
    }
}
