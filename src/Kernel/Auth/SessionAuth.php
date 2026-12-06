<?php

declare(strict_types=1);

namespace Clube\Kernel\Auth;

use Clube\Kernel\Database\Connection;

/**
 * Autenticação por sessão (web). Guarda apenas o id do usuário na sessão e
 * recarrega os dados do banco a cada requisição (fonte da verdade no banco).
 */
final class SessionAuth
{
    public function __construct(private readonly Connection $connection)
    {
    }

    public function iniciarSessao(): void
    {
        if (PHP_SAPI !== 'cli' && session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
    }

    /**
     * @return array{id:int, nome:string, email:string, is_admin:bool, operacional:bool, associado_id:?int}|null
     */
    public function usuarioAtual(): ?array
    {
        $this->iniciarSessao();
        $id = $_SESSION['user_id'] ?? null;
        if (!is_int($id)) {
            return null;
        }

        $stmt = $this->connection->pdo()->prepare(
            'SELECT id, nome, email, is_admin, operacional, associado_id
               FROM usuarios WHERE id = ? AND ativo = 1 LIMIT 1'
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if ($row === false) {
            return null;
        }

        return [
            'id' => (int) $row['id'],
            'nome' => (string) $row['nome'],
            'email' => (string) $row['email'],
            'is_admin' => (bool) $row['is_admin'],
            'operacional' => (bool) $row['operacional'],
            'associado_id' => $row['associado_id'] !== null ? (int) $row['associado_id'] : null,
        ];
    }

    /**
     * Valida e-mail e senha; em sucesso, grava o id na sessão.
     */
    public function entrar(string $email, string $senha): bool
    {
        $stmt = $this->connection->pdo()->prepare(
            'SELECT id, senha_hash FROM usuarios WHERE email = ? AND ativo = 1 LIMIT 1'
        );
        $stmt->execute([$email]);
        $row = $stmt->fetch();

        if ($row === false || !password_verify($senha, (string) $row['senha_hash'])) {
            return false;
        }

        $this->iniciarSessao();
        $_SESSION['user_id'] = (int) $row['id'];
        session_regenerate_id(true);

        return true;
    }

    public function sair(): void
    {
        $this->iniciarSessao();
        $_SESSION = [];
        if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
    }
}
