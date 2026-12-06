<?php

declare(strict_types=1);

namespace Clube\Kernel\Database;

use Clube\Kernel\Config\Config;
use PDO;

/**
 * Conexão PDO única (lazy). Isola o resto do sistema dos detalhes do driver.
 * Repositórios dependem desta classe, não de PDO global.
 */
final class Connection
{
    private ?PDO $pdo = null;

    public function __construct(private readonly Config $config)
    {
    }

    public function pdo(): PDO
    {
        if ($this->pdo !== null) {
            return $this->pdo;
        }

        $dsn = (string) $this->config->get('database.dsn', 'sqlite:storage/database.sqlite');
        $user = $this->config->get('database.user');
        $pass = $this->config->get('database.pass');

        $dsn = $this->normalizarSqlite($dsn);

        $this->pdo = new PDO(
            $dsn,
            is_string($user) && $user !== '' ? $user : null,
            is_string($pass) && $pass !== '' ? $pass : null,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ],
        );

        if (str_starts_with($dsn, 'sqlite:')) {
            $this->pdo->exec('PRAGMA foreign_keys = ON');
        }

        return $this->pdo;
    }

    /**
     * Resolve caminho relativo do SQLite contra a raiz do projeto e garante a pasta.
     */
    private function normalizarSqlite(string $dsn): string
    {
        if (!str_starts_with($dsn, 'sqlite:') || str_contains($dsn, ':memory:')) {
            return $dsn;
        }

        $path = substr($dsn, 7);
        if (!preg_match('#^([A-Za-z]:|/|\\\\)#', $path)) {
            $path = $this->config->basePath . '/' . $path;
        }

        $dir = dirname($path);
        if (!is_dir($dir)) {
            @mkdir($dir, 0777, true);
        }

        return 'sqlite:' . $path;
    }
}
