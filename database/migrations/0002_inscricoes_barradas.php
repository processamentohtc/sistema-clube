<?php

declare(strict_types=1);

use Clube\Kernel\Database\Esquema;
use Clube\Kernel\Database\Migration;
use Clube\Kernel\Database\Tabela;

/**
 * Convidados barrados pelo limite de inscrições da mesma rede, para avisar a
 * equipe. Uma linha por evento: só a contagem, sem dados de quem tentou.
 */
return new class () extends Migration {
    public function estrutura(Esquema $esquema): void
    {
        $esquema->criar('inscricoes_barradas', static function (Tabela $t): void {
            $t->referencia('evento_id', 'eventos', excluirJunto: true);
            $t->inteiro('vezes');
            $t->dataHora('ultima_em');
            $t->chavePrimaria('evento_id');
        });
    }
};
