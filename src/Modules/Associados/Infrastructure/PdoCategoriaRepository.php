<?php

declare(strict_types=1);

namespace Clube\Modules\Associados\Infrastructure;

use Clube\Kernel\Database\Connection;
use Clube\Modules\Associados\Domain\CategoriaAssociacao;
use Clube\Modules\Associados\Domain\CategoriaRepository;

final class PdoCategoriaRepository implements CategoriaRepository
{
    public function __construct(private readonly Connection $connection)
    {
    }

    public function ativas(): array
    {
        $rows = $this->connection->pdo()
            ->query('SELECT * FROM categorias_associacao WHERE ativo = 1 ORDER BY nome')
            ->fetchAll();

        return array_map(fn (array $row): CategoriaAssociacao => $this->hidratar($row), $rows);
    }

    public function porId(int $id): ?CategoriaAssociacao
    {
        $stmt = $this->connection->pdo()->prepare('SELECT * FROM categorias_associacao WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch();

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
