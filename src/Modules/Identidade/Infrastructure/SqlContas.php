<?php

declare(strict_types=1);

namespace Clube\Modules\Identidade\Infrastructure;

use Clube\Kernel\Database\Carimbo;
use Clube\Kernel\Database\Connection;
use Clube\Kernel\Rbac\Papel;
use Clube\Kernel\Support\Relogio;
use Clube\Modules\Identidade\Domain\Contas;
use Doctrine\DBAL\ParameterType;
use Psr\Clock\ClockInterface;

final class SqlContas implements Contas
{
    public function __construct(
        private readonly Connection $connection,
        private readonly ClockInterface $relogio = new Relogio(),
    ) {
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

    public function emailEmUso(string $email): bool
    {
        return $this->connection->db()->fetchOne('SELECT id FROM usuarios WHERE email = ?', [mb_strtolower($email)]) !== false;
    }

    public function criarAdministrador(string $nome, string $email): int
    {
        $db = $this->connection->db();
        $logicos = ['is_admin' => true, 'operacional' => true, 'ativo' => true];
        $db->insert('usuarios', [
            'nome' => $nome,
            'email' => mb_strtolower($email),
            'criado_em' => Carimbo::gravar($this->relogio->now()),
        ] + $logicos, array_fill_keys(array_keys($logicos), ParameterType::BOOLEAN));
        $id = (int) $db->lastInsertId();
        $db->insert('papel_usuario', [
            'papel_id' => (int) $db->fetchOne('SELECT id FROM papeis WHERE nome = ?', [Papel::Administrador->value]),
            'usuario_id' => $id,
        ]);

        return $id;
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
