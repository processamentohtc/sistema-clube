<?php

declare(strict_types=1);

namespace Clube\Kernel\Database;

use PDO;

/**
 * Executa migrations (.sql) em ordem de nome, uma vez cada, dentro de transação.
 * Registra as aplicadas na tabela `migrations`.
 */
final class Migrator
{
    public function __construct(
        private readonly Connection $connection,
        private readonly string $directory,
    ) {
    }

    /**
     * @return list<string> nomes das migrations aplicadas nesta execução
     */
    public function run(): array
    {
        $pdo = $this->connection->pdo();
        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS migrations (
                arquivo TEXT PRIMARY KEY,
                aplicada_em TEXT NOT NULL DEFAULT (datetime(\'now\'))
            )'
        );

        /** @var list<string> $jaAplicadas */
        $jaAplicadas = $pdo->query('SELECT arquivo FROM migrations')->fetchAll(PDO::FETCH_COLUMN);
        $aplicadasSet = array_flip($jaAplicadas);

        $executadas = [];
        foreach (glob($this->directory . '/*.sql') ?: [] as $arquivo) {
            $nome = basename($arquivo);
            if (isset($aplicadasSet[$nome])) {
                continue;
            }

            $sql = (string) file_get_contents($arquivo);

            $pdo->beginTransaction();
            try {
                $pdo->exec($sql);
                $stmt = $pdo->prepare('INSERT INTO migrations (arquivo) VALUES (?)');
                $stmt->execute([$nome]);
                $pdo->commit();
            } catch (\Throwable $e) {
                $pdo->rollBack();
                throw $e;
            }

            $executadas[] = $nome;
        }

        return $executadas;
    }
}
