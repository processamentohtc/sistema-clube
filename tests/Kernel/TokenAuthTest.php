<?php

declare(strict_types=1);

namespace Clube\Tests\Kernel;

use Clube\Kernel\Auth\TokenAuth;
use Clube\Kernel\Config\Config;
use Clube\Kernel\Database\Connection;
use Clube\Kernel\Database\Migrator;
use PDO;
use PHPUnit\Framework\TestCase;

final class TokenAuthTest extends TestCase
{
    private Connection $connection;
    private TokenAuth $tokens;

    protected function setUp(): void
    {
        $raiz = dirname(__DIR__, 2);
        $config = new Config(['database' => ['dsn' => 'sqlite::memory:']], $raiz);
        $this->connection = new Connection($config);
        (new Migrator($this->connection, $raiz . '/database/migrations'))->run();
        $this->tokens = new TokenAuth($this->connection);
    }

    private function criarUsuario(bool $operacional = true): int
    {
        $pdo = $this->connection->pdo();
        $pdo->prepare(
            'INSERT INTO usuarios (nome, email, senha_hash, is_admin, operacional, ativo)
             VALUES (?, ?, ?, 0, ?, 1)'
        )->execute(['Integração', 'api@clube.test', 'x', $operacional ? 1 : 0]);

        return (int) $pdo->lastInsertId();
    }

    public function testGeraTokenEAutentica(): void
    {
        $id = $this->criarUsuario();

        $token = $this->tokens->gerar($id, 'Integração financeiro');
        self::assertStringStartsWith('clube_', $token);

        $usuario = $this->tokens->autenticar($token);
        self::assertNotNull($usuario);
        self::assertSame($id, $usuario['id']);
        self::assertTrue($usuario['operacional']);
    }

    public function testGuardaApenasHashNuncaOValor(): void
    {
        $id = $this->criarUsuario();
        $token = $this->tokens->gerar($id, 'x');

        $guardado = (string) $this->connection->pdo()
            ->query('SELECT token_hash FROM api_tokens LIMIT 1')
            ->fetchColumn();

        self::assertNotSame($token, $guardado);
        self::assertSame(hash('sha256', $token), $guardado);
    }

    public function testTokenInvalidoNaoAutentica(): void
    {
        $this->criarUsuario();
        self::assertNull($this->tokens->autenticar('clube_naoexiste'));
    }

    public function testTokenRevogadoNaoAutentica(): void
    {
        $id = $this->criarUsuario();
        $token = $this->tokens->gerar($id, 'x');

        $tokenId = (int) $this->connection->pdo()->query('SELECT id FROM api_tokens LIMIT 1')->fetchColumn();
        $this->tokens->revogar($tokenId);

        self::assertNull($this->tokens->autenticar($token));
    }

    public function testUsuarioInativoNaoAutentica(): void
    {
        $id = $this->criarUsuario();
        $token = $this->tokens->gerar($id, 'x');
        $this->connection->pdo()->prepare('UPDATE usuarios SET ativo = 0 WHERE id = ?')->execute([$id]);

        self::assertNull($this->tokens->autenticar($token));
    }

    public function testRegistrarComValorEhIdempotente(): void
    {
        $id = $this->criarUsuario();
        $this->tokens->registrarComValor($id, 'dev', 'clube_fixo_dev');
        $this->tokens->registrarComValor($id, 'dev', 'clube_fixo_dev');

        $total = (int) $this->connection->pdo()->query('SELECT COUNT(*) FROM api_tokens')->fetchColumn();
        self::assertSame(1, $total);
        self::assertNotNull($this->tokens->autenticar('clube_fixo_dev'));
    }
}
