<?php

declare(strict_types=1);

use Clube\Kernel\Database\Esquema;
use Clube\Kernel\Database\Migration;
use Clube\Kernel\Database\Tabela;

/**
 * A fila de tarefas, as rotinas com hora marcada e os vínculos com outros sistemas (ADR 0020).
 */
return new class () extends Migration {
    public function estrutura(Esquema $esquema): void
    {
        $esquema->criar('tarefas', static function (Tabela $t): void {
            $t->id();
            $t->texto('nome', 100);                        // "mensalidades.atualizar"
            $t->texto('chave', 190);                       // a mesma tarefa não entra duas vezes
            $t->textoLongo('dados');                       // JSON
            $t->inteiro('tentativas', padrao: 0);
            $t->dataHora('proxima_em');
            $t->dataHora('reservada_ate', opcional: true); // alguém está fazendo
            $t->logico('de_novo', padrao: false);          // foi pedida outra vez enquanto rodava
            $t->dataHora('parada_em', opcional: true);     // espera uma pessoa
            $t->textoLongo('erro', opcional: true);
            $t->dataHora('criada_em');
            $t->unico('chave');
            $t->indice('parada_em', 'proxima_em');
        });

        $esquema->criar('rotinas', static function (Tabela $t): void {
            $t->texto('nome', 100);
            $t->dataHora('ultima_em');
            $t->chavePrimaria('nome');
        });

        $esquema->criar('vinculos', static function (Tabela $t): void {
            $t->id();
            $t->texto('sistema', 40);
            $t->texto('tipo', 40);
            $t->texto('externo', 100);  // a chave de lá, que nunca vira chave nossa
            $t->inteiro('nosso');
            $t->dataHora('criado_em');
            $t->unico('sistema', 'tipo', 'externo');
            $t->unico('sistema', 'tipo', 'nosso');
        });
    }
};
