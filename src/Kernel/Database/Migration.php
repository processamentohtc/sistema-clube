<?php

declare(strict_types=1);

namespace Clube\Kernel\Database;

use Doctrine\DBAL\Connection as DbalConnection;

/**
 * Um passo na evolução do banco. Cada arquivo de database/migrations devolve uma
 * classe anônima que estende esta. Depois de publicada, uma migration nunca muda:
 * a correção é outra migration.
 */
abstract class Migration
{
    abstract public function estrutura(Esquema $esquema): void;

    /**
     * Ajuste de dados existentes, depois da mudança de estrutura. SQL padrão.
     */
    public function dados(DbalConnection $db): void
    {
    }
}
