<?php

declare(strict_types=1);

namespace Clube\Kernel\Auth;

use Clube\Kernel\Database\Carimbo;
use Clube\Kernel\Database\Connection;
use Clube\Kernel\Support\Relogio;
use Psr\Clock\ClockInterface;

/**
 * Autenticação por token Bearer, para acesso de MÁQUINA (integração/app) à API.
 *
 * O token é um segredo de alta entropia: guardamos só o HASH (SHA-256), nunca
 * o valor. A busca é direta pelo hash (rápida, indexada). O valor em claro só
 * existe no momento em que é gerado — é devolvido uma única vez.
 */
final class TokenAuth
{
    private const PREFIXO = 'clube_';
    private const PREFIXO_GUARDADO = 14; // "clube_" + 8 chars, para identificar na interface

    public function __construct(
        private readonly Connection $connection,
        private readonly ClockInterface $relogio = new Relogio(),
    ) {
    }

    /**
     * Gera um token novo para o usuário e devolve o valor em claro UMA vez.
     */
    public function gerar(int $usuarioId, string $nome): string
    {
        $token = self::PREFIXO . bin2hex(random_bytes(24));
        $this->inserir($usuarioId, $nome, $token);

        return $token;
    }

    /**
     * Registra um token com valor conhecido (ex.: seed de desenvolvimento),
     * de forma idempotente. Não use para produção.
     */
    public function registrarComValor(int $usuarioId, string $nome, string $token): void
    {
        if ($this->existeHash($this->hash($token))) {
            return;
        }
        $this->inserir($usuarioId, $nome, $token);
    }

    /**
     * Resolve o usuário dono de um token válido (não revogado, usuário ativo).
     * Atualiza o último uso. Devolve o mesmo formato de SessionAuth::usuarioAtual.
     *
     * @return array{id:int, nome:string, email:string, is_admin:bool, operacional:bool, associado_id:?int}|null
     */
    public function autenticar(string $token): ?array
    {
        $db = $this->connection->db();
        $row = $db->fetchAssociative(
            'SELECT t.id AS token_id, u.id, u.nome, u.email, u.is_admin, u.operacional, u.associado_id
               FROM api_tokens t
               JOIN usuarios u ON u.id = t.usuario_id
              WHERE t.token_hash = ? AND t.revogado_em IS NULL AND u.ativo = TRUE',
            [$this->hash($token)],
        );
        if ($row === false) {
            return null;
        }

        $db->update('api_tokens', ['ultimo_uso_em' => $this->agora()], ['id' => (int) $row['token_id']]);

        return [
            'id' => (int) $row['id'],
            'nome' => (string) $row['nome'],
            'email' => (string) $row['email'],
            'is_admin' => (bool) $row['is_admin'],
            'operacional' => (bool) $row['operacional'],
            'associado_id' => $row['associado_id'] !== null ? (int) $row['associado_id'] : null,
        ];
    }

    public function revogar(int $tokenId): void
    {
        $this->connection->db()->executeStatement(
            'UPDATE api_tokens SET revogado_em = ? WHERE id = ? AND revogado_em IS NULL',
            [$this->agora(), $tokenId],
        );
    }

    private function inserir(int $usuarioId, string $nome, string $token): void
    {
        $this->connection->db()->insert('api_tokens', [
            'usuario_id' => $usuarioId,
            'nome' => $nome,
            'prefixo' => substr($token, 0, self::PREFIXO_GUARDADO),
            'token_hash' => $this->hash($token),
            'criado_em' => $this->agora(),
        ]);
    }

    private function existeHash(string $hash): bool
    {
        return $this->connection->db()->fetchOne('SELECT id FROM api_tokens WHERE token_hash = ?', [$hash]) !== false;
    }

    private function agora(): string
    {
        return Carimbo::gravar($this->relogio->now());
    }

    private function hash(string $token): string
    {
        return hash('sha256', $token);
    }
}
