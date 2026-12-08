<?php

declare(strict_types=1);

namespace Clube\Modules\Identidade\Infrastructure;

use Clube\Kernel\Database\Connection;
use Clube\Modules\Identidade\Domain\Contas;

final class SqlContas implements Contas
{
    public function __construct(private readonly Connection $connection)
    {
    }

    public function idPorEmail(string $email): ?int
    {
        $id = $this->connection->db()->fetchOne(
            'SELECT id FROM usuarios WHERE email = ? AND ativo = TRUE',
            [mb_strtolower($email)],
        );

        return $id === false ? null : (int) $id;
    }

    public function nome(int $usuarioId): ?string
    {
        return $this->coluna('SELECT nome FROM usuarios WHERE id = ? AND ativo = TRUE', $usuarioId);
    }

    public function email(int $usuarioId): ?string
    {
        return $this->coluna('SELECT email FROM usuarios WHERE id = ? AND ativo = TRUE', $usuarioId);
    }

    public function papeis(int $usuarioId): array
    {
        return array_map('strval', $this->connection->db()->fetchFirstColumn(
            'SELECT p.nome FROM papeis p JOIN papel_usuario pu ON pu.papel_id = p.id WHERE pu.usuario_id = ? ORDER BY p.nome',
            [$usuarioId],
        ));
    }

    private function coluna(string $sql, int $usuarioId): ?string
    {
        $valor = $this->connection->db()->fetchOne($sql, [$usuarioId]);

        return $valor === false ? null : (string) $valor;
    }
}
