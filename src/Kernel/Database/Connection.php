<?php

declare(strict_types=1);

namespace Clube\Kernel\Database;

use Clube\Kernel\Config\Config;
use Doctrine\DBAL\Configuration;
use Doctrine\DBAL\Connection as DbalConnection;
use Doctrine\DBAL\Driver\AbstractSQLiteDriver\Middleware\EnableForeignKeys;
use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\Platforms\MariaDBPlatform;
use Doctrine\DBAL\Platforms\PostgreSQLPlatform;
use Doctrine\DBAL\Platforms\SQLitePlatform;
use Doctrine\DBAL\TransactionIsolationLevel;

/**
 * Conexão com o banco (aberta só no primeiro uso). Único lugar que sabe QUAL
 * banco está por trás; os demais usam SQL padrão pelo DBAL (ADR 0007).
 *
 * O prefixo escolhe o bloco de configuração: 'database' (operacional, padrão) ou
 * 'auditoria' (banco separado — ver AuditConnection e doc 15).
 */
class Connection
{
    private ?DbalConnection $db = null;

    public function __construct(
        private readonly Config $config,
        private readonly string $prefixo = 'database',
    ) {
    }

    public function db(): DbalConnection
    {
        return $this->db ??= $this->abrir();
    }

    /**
     * Executa uma mudança de estrutura, como "tudo ou nada" onde o banco permite.
     *
     * SQLite altera tabelas recriando-as; com as chaves estrangeiras ligadas, isso
     * apagaria os registros ligados a elas. Por isso são desligadas durante a mudança
     * e conferidas no fim. O MariaDB confirma cada mudança de estrutura na hora, sem
     * desfazer: faça backup antes de atualizar e mantenha cada migration pequena.
     *
     * @param \Closure(DbalConnection): void $mudanca
     */
    public function alterarEstrutura(\Closure $mudanca): void
    {
        $db = $this->db();
        if ($db->getDatabasePlatform() instanceof MariaDBPlatform) {
            $mudanca($db);

            return;
        }
        $sqlite = $db->getDatabasePlatform() instanceof SQLitePlatform;

        if ($sqlite) {
            $db->executeStatement('PRAGMA foreign_keys = OFF');
        }
        try {
            $db->transactional(static function (DbalConnection $db) use ($mudanca, $sqlite): void {
                $mudanca($db);
                if ($sqlite && $db->fetchAllAssociative('PRAGMA foreign_key_check') !== []) {
                    throw new \RuntimeException('A mudança deixaria registros apontando para o que não existe.');
                }
            });
        } finally {
            if ($sqlite) {
                $db->executeStatement('PRAGMA foreign_keys = ON');
            }
        }
    }

    /**
     * Lê vários pedaços como se fossem de um mesmo instante, mesmo com gente usando o sistema.
     *
     * @param \Closure(DbalConnection): void $leitura
     */
    public function fotografar(\Closure $leitura): void
    {
        $db = $this->db();
        $postgres = $db->getDatabasePlatform() instanceof PostgreSQLPlatform;
        if ($postgres) { // os outros dois já são assim
            $db->setTransactionIsolation(TransactionIsolationLevel::REPEATABLE_READ);
        }
        try {
            $db->transactional($leitura);
        } finally {
            if ($postgres) {
                $db->setTransactionIsolation(TransactionIsolationLevel::READ_COMMITTED);
            }
        }
    }

    /**
     * Depois de gravar ids escolhidos por nós, o próximo automático continua do maior. Só o
     * PostgreSQL precisa que se diga.
     */
    public function continuarNumeracao(string $tabela): void
    {
        $db = $this->db();
        if ($db->getDatabasePlatform() instanceof PostgreSQLPlatform) {
            $db->executeQuery(
                "SELECT setval(pg_get_serial_sequence(?, 'id'), COALESCE(MAX(id), 1), MAX(id) IS NOT NULL) FROM " . $db->quoteSingleIdentifier($tabela),
                [$tabela],
            );
        }
    }

    private function abrir(): DbalConnection
    {
        $dsn = (string) $this->config->get($this->prefixo . '.dsn', '');
        [$tipo, $resto] = array_pad(explode(':', $dsn, 2), 2, '');

        return match ($tipo) {
            'sqlite' => $this->abrirSqlite($resto),
            'pgsql' => $this->abrirServidor('pdo_pgsql', 5432, 'utf8', $resto),
            'mariadb' => $this->abrirServidor('pdo_mysql', 3306, 'utf8mb4', $resto),
            default => throw new \InvalidArgumentException(sprintf(
                'Banco não suportado em "%s": "%s". Use sqlite:, pgsql: ou mariadb: (ver ADR 0007).',
                $this->prefixo,
                $tipo,
            )),
        };
    }

    private function abrirSqlite(string $caminho): DbalConnection
    {
        $configuracao = new Configuration();
        $configuracao->setMiddlewares([new EnableForeignKeys()]);

        if ($caminho === ':memory:') {
            return DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true], $configuracao);
        }

        // Caminho relativo parte da raiz do projeto, não da pasta de quem executa.
        if (preg_match('#^([A-Za-z]:|/|\\\\)#', $caminho) !== 1) {
            $caminho = $this->config->basePath . '/' . $caminho;
        }
        if (!is_dir(dirname($caminho))) {
            @mkdir(dirname($caminho), 0777, true);
        }

        return DriverManager::getConnection(['driver' => 'pdo_sqlite', 'path' => $caminho], $configuracao);
    }

    /**
     * @param 'pdo_pgsql'|'pdo_mysql' $driver
     */
    private function abrirServidor(string $driver, int $porta, string $charset, string $opcoes): DbalConnection
    {
        $lidas = [];
        foreach (array_filter(explode(';', $opcoes)) as $par) {
            [$nome, $valor] = array_pad(explode('=', $par, 2), 2, '');
            $lidas[trim($nome)] = trim($valor);
        }
        if (($lidas['dbname'] ?? '') === '') {
            throw new \InvalidArgumentException('Informe o banco na configuração: "...:host=...;port=...;dbname=...".');
        }

        $parametros = [
            'driver' => $driver,
            'host' => $lidas['host'] ?? '127.0.0.1',
            'port' => (int) ($lidas['port'] ?? $porta),
            'dbname' => $lidas['dbname'],
            'user' => (string) $this->config->get($this->prefixo . '.user', ''),
            'password' => (string) $this->config->get($this->prefixo . '.pass', ''),
            'charset' => $charset,
        ];
        if ($driver === 'pdo_mysql') {
            $parametros['driverOptions'] = [\PDO::ATTR_EMULATE_PREPARES => false];
            $parametros['defaultTableOptions'] = ['charset' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci'];
        } elseif (isset($lidas['sslmode'])) {
            $parametros['sslmode'] = $lidas['sslmode'];
        }

        $db = DriverManager::getConnection($parametros);
        if ($driver === 'pdo_mysql' && !$db->getDatabasePlatform() instanceof MariaDBPlatform) {
            throw new \InvalidArgumentException('O servidor não é MariaDB. MySQL não é testado neste projeto (ver ADR 0007).');
        }

        return $db;
    }
}
