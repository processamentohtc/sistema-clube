<?php

declare(strict_types=1);

use Clube\Kernel\Database\Esquema;
use Clube\Kernel\Database\Migration;
use Clube\Kernel\Database\Tabela;

/**
 * A trilha como nasceu. Bancos criados antes deste arquivo já têm a tabela.
 */
return new class () extends Migration {
    public function estrutura(Esquema $esquema): void
    {
        if ($esquema->existe('registros_auditoria')) {
            return;
        }
        $esquema->criar('registros_auditoria', static function (Tabela $t): void {
            $t->id();
            $t->texto('ocorrido_em', 32); // ISO 8601 em UTC, com o fuso escrito
            $t->texto('tipo', 20);
            $t->texto('usuario', 190);
            $t->inteiro('usuario_id', opcional: true);
            $t->texto('ip', 64, opcional: true);
            $t->texto('sistema_operacional', 100, opcional: true);
            $t->texto('navegador', 100, opcional: true);
            $t->texto('dispositivo', 100, opcional: true);
            $t->texto('modulo', 190, opcional: true);
            $t->texto('operacao', 190, opcional: true);
            $t->textoLongo('alvo', opcional: true);
            $t->textoLongo('descricao');
            $t->textoLongo('user_agent', opcional: true);
            $t->textoLongo('detalhes', opcional: true);
            $t->indice('ocorrido_em');
            $t->indice('usuario');
            $t->indice('modulo');
        });
    }
};
