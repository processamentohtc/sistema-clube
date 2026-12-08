<?php

declare(strict_types=1);

use Clube\Kernel\Database\Esquema;
use Clube\Kernel\Database\Migration;
use Doctrine\DBAL\Connection as DbalConnection;

/**
 * As categorias com que o clube começa. Antes, só existiam nos dados de demonstração.
 */
return new class () extends Migration {
    public function estrutura(Esquema $esquema): void
    {
    }

    public function dados(DbalConnection $db): void
    {
        foreach (['Titular', 'Familiar', 'Temporário'] as $nome) {
            if ($db->fetchOne('SELECT id FROM categorias_associacao WHERE nome = ?', [$nome]) === false) {
                $db->insert('categorias_associacao', ['nome' => $nome]);
            }
        }
    }
};
