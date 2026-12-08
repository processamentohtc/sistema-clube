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
    /**
     * Hash de uma senha aleatória descartada. Conferir contra ele quando a conta
     * não existe iguala o tempo de resposta, que assim não revela quem tem conta.
     */
    private const string HASH_DE_NINGUEM
        = '$argon2id$v=19$m=65536,t=4,p=1$REtGd1ZNRW5TNGoxaTBMNA$so9UrK1TnKjlgfpruNHFNxfWv0k4Cx4+bOZMXVhJ79c';

    public function __construct(private readonly Connection $connection)
    {
    }

    /**
     * Retoma a sessão de quem já tem uma; nunca cria. Assim, visitar o site não
     * gera cookie, e um envio vindo de outro site (que chega sem o cookie) não
     * recebe uma sessão nova que derrubaria o login da pessoa.
     */
    private function retomarSessao(): void
    {
        if (isset($_COOKIE[(string) session_name()])) {
            $this->iniciarSessao();
        }
    }

    private function iniciarSessao(): void
    {
        if (PHP_SAPI !== 'cli' && session_status() !== PHP_SESSION_ACTIVE) {
            session_start([
                'use_strict_mode' => true,
                'cookie_httponly' => true,
                'cookie_samesite' => 'Lax',
                'cookie_secure' => $this->conexaoSegura(),
            ]);
        }
    }

    /**
     * HTTPS direto ou terminado num proxy. Confiar no cabeçalho aqui é inofensivo:
     * ele só pode tornar o cookie MAIS restrito.
     */
    private function conexaoSegura(): bool
    {
        $https = $_SERVER['HTTPS'] ?? '';

        return ($https !== '' && $https !== 'off') || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
    }

    /**
     * @return array{id:int, nome:string, email:string, is_admin:bool, operacional:bool, associado_id:?int}|null
     */
    public function usuarioAtual(): ?array
    {
        $this->retomarSessao();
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

        $confere = password_verify($senha, $row === false ? self::HASH_DE_NINGUEM : (string) $row['senha_hash']);
        if ($row === false || !$confere) {
            return false;
        }

        $this->iniciarSessao();
        $_SESSION['user_id'] = (int) $row['id'];
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }

        return true;
    }

    /**
     * Nome do dono da conta, para a auditoria; null se não houver conta ativa.
     */
    public function nomeDaConta(string $email): ?string
    {
        $stmt = $this->connection->pdo()->prepare('SELECT nome FROM usuarios WHERE email = ? AND ativo = 1 LIMIT 1');
        $stmt->execute([$email]);
        $nome = $stmt->fetchColumn();

        return $nome === false ? null : (string) $nome;
    }

    public function sair(): void
    {
        $this->retomarSessao();
        $_SESSION = [];
        if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
    }
}
