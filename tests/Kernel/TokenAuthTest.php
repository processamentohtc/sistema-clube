<?php

declare(strict_types=1);

namespace Clube\Tests\Kernel;

use Clube\Kernel\Auth\TokenAuth;
use Clube\Kernel\Config\Config;
use Clube\Kernel\Database\Connection;
use Clube\Tests\BancoDeTeste;
use Doctrine\DBAL\ParameterType;
use PHPUnit\Framework\TestCase;

final class TokenAuthTest extends TestCase
{
    private Connection $connection;
    private TokenAuth $tokens;

    protected function setUp(): void
    {
        $raiz = dirname(__DIR__, 2);
        $config = new Config(['database' => BancoDeTeste::vazio()], $raiz);
        $this->connection = new Connection($config);
        BancoDeTeste::migrar($this->connection);
        $this->tokens = new TokenAuth($this->connection);
    }

    private function criarUsuario(bool $operacional = true): int
    {
        $db = $this->connection->db();
        $db->insert('usuarios', [
            'nome' => 'Integração',
            'email' => 'api@clube.test',
            'senha_hash' => 'x',
            'operacional' => $operacional,
            'criado_em' => '2026-12-08 12:00:00',
        ], ['operacional' => ParameterType::BOOLEAN]);

        return (int) $db->lastInsertId();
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

        $guardado = (string) $this->connection->db()->fetchOne('SELECT token_hash FROM api_tokens');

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

        $tokenId = (int) $this->connection->db()->fetchOne('SELECT id FROM api_tokens');
        $this->tokens->revogar($tokenId);

        self::assertNull($this->tokens->autenticar($token));
    }

    public function testUsuarioInativoNaoAutentica(): void
    {
        $id = $this->criarUsuario();
        $token = $this->tokens->gerar($id, 'x');
        $this->connection->db()->executeStatement('UPDATE usuarios SET ativo = FALSE WHERE id = ?', [$id]);

        self::assertNull($this->tokens->autenticar($token));
    }

    public function testRegistrarComValorEhIdempotente(): void
    {
        $id = $this->criarUsuario();
        $this->tokens->registrarComValor($id, 'dev', 'clube_fixo_dev');
        $this->tokens->registrarComValor($id, 'dev', 'clube_fixo_dev');

        $total = (int) $this->connection->db()->fetchOne('SELECT COUNT(*) FROM api_tokens');
        self::assertSame(1, $total);
        self::assertNotNull($this->tokens->autenticar('clube_fixo_dev'));
    }
}
