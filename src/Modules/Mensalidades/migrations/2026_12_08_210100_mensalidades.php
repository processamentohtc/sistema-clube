<?php

declare(strict_types=1);

use Clube\Kernel\Database\Esquema;
use Clube\Kernel\Database\Migration;
use Clube\Kernel\Database\Tabela;

/**
 * Cópia do que o sistema financeiro diz. Sem valores nem boletos: só o necessário.
 */
return new class () extends Migration {
    public function estrutura(Esquema $esquema): void
    {
        $esquema->criar('mensalidades', static function (Tabela $t): void {
            $t->inteiro('associado_id');
            $t->texto('situacao', 20);                       // em_dia | em_atraso | nao_encontrado
            $t->texto('em_aberto_desde', 10, opcional: true); // dia, como 2026-11-05
            $t->dataHora('conferida_em');
            $t->chavePrimaria('associado_id');
            $t->indice('conferida_em');
        });
    }
};
