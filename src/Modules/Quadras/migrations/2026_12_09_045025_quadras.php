<?php

declare(strict_types=1);

use Clube\Kernel\Database\Esquema;
use Clube\Kernel\Database\Migration;
use Clube\Kernel\Database\Tabela;

/**
 * Quadras. Depois de publicada, uma migration não muda: crie outra.
 */
return new class () extends Migration {
    public function estrutura(Esquema $esquema): void
    {
        $esquema->criar('quadras', static function (Tabela $t): void {
            $t->id();
            $t->texto('nome', 120);
            $t->texto('busca', 120); // o nome sem acento nem maiúscula
            $t->texto('nome_ativo', 120, opcional: true); // igual a busca; nulo quando excluída
            $t->texto('descricao', 150, opcional: true);
            $t->texto('abre', 5);  // "07:00", na hora do clube
            $t->texto('fecha', 5); // "22:00"; "24:00" é meia-noite
            $t->inteiro('duracao'); // minutos de cada reserva
            $t->logico('aceita_reservas', padrao: true);
            $t->dataHora('criado_em');
            $t->dataHora('excluido_em', opcional: true);
            $t->indice('busca');
            $t->unico('nome_ativo');
        });
    }
};
