<?php

declare(strict_types=1);

namespace Clube\Kernel\Rbac;

use Clube\Kernel\Database\Connection;

/**
 * Motor central de autorização (RBAC), apoiado no banco.
 *
 * Regra "negar por padrão": sem usuário, nega. Admin (is_admin) passa tudo.
 * Caso contrário, verifica se alguma role do usuário concede a permissão.
 * As permissões são declaradas por módulo (namespace 'modulo.acao').
 *
 * @phpstan-param array{id?:int, is_admin?:bool}|mixed $user
 */
final class AccessControl
{
    public function __construct(private readonly Connection $connection)
    {
    }

    public function allows(mixed $user, string $permission): bool
    {
        if (!is_array($user)) {
            return false;
        }

        if (($user['is_admin'] ?? false) === true) {
            return true;
        }

        $usuarioId = $user['id'] ?? null;
        if (!is_int($usuarioId)) {
            return false;
        }

        return (int) $this->connection->db()->fetchOne(
            'SELECT COUNT(*)
               FROM permissao_papel pp
               JOIN papel_usuario pu ON pu.papel_id = pp.papel_id
               JOIN permissoes p ON p.id = pp.permissao_id
              WHERE pu.usuario_id = ? AND p.nome = ?',
            [$usuarioId, $permission],
        ) > 0;
    }
}
