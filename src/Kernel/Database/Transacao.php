<?php

declare(strict_types=1);

namespace Clube\Kernel\Database;

/**
 * Executa um bloco de escrita como "tudo ou nada" no banco operacional.
 * Permite que casos de uso que tocam mais de um agregado fiquem íntegros sem
 * conhecer PDO. Dispare eventos de domínio DEPOIS, com a gravação já garantida.
 */
final class Transacao
{
    public function __construct(private readonly Connection $connection)
    {
    }

    /**
     * @template T
     * @param \Closure(): T $bloco
     * @return T
     */
    public function executar(\Closure $bloco): mixed
    {
        $pdo = $this->connection->pdo();
        $pdo->beginTransaction();

        try {
            $resultado = $bloco();
            $pdo->commit();

            return $resultado;
        } catch (\Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }
}
