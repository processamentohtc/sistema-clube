<?php

declare(strict_types=1);

use Clube\Kernel\Database\Esquema;
use Clube\Kernel\Database\Migration;
use Clube\Kernel\Database\Tabela;
use Doctrine\DBAL\Connection as DbalConnection;

/**
 * Reservas de quadra. `reservas_ocupacao` tem uma linha por meia hora ocupada, com valor
 * único por quadra: é o banco que impede duas reservas no mesmo horário, em qualquer banco
 * suportado e mesmo com dois cliques no mesmo instante.
 */
return new class () extends Migration {
    public function estrutura(Esquema $esquema): void
    {
        $esquema->criar('reservas', static function (Tabela $t): void {
            $t->id();
            $t->referencia('quadra_id', 'quadras');
            $t->referencia('associado_id', 'associados', opcional: true); // nulo: horário bloqueado pela equipe
            $t->dataHora('inicio_em'); // na hora do clube
            $t->dataHora('fim_em');
            $t->texto('motivo', 120, opcional: true); // de um bloqueio
            $t->logico('feita_pela_equipe', padrao: false);
            $t->dataHora('criado_em');
            $t->dataHora('cancelado_em', opcional: true);
            $t->indice('inicio_em');
        });

        $esquema->criar('reservas_ocupacao', static function (Tabela $t): void {
            $t->referencia('reserva_id', 'reservas', excluirJunto: true);
            $t->inteiro('quadra_id');
            $t->dataHora('meia_hora'); // início de cada meia hora ocupada, na hora do clube
            $t->chavePrimaria('quadra_id', 'meia_hora');
        });

        $esquema->criar('reservas_regras', static function (Tabela $t): void {
            $t->inteiro('id'); // sempre 1: as regras são uma só
            $t->chavePrimaria('id');
            $t->inteiro('dias_de_antecedencia');
            $t->inteiro('reservas_por_associado');
            $t->inteiro('cancelar_ate_horas');
        });
    }

    public function dados(DbalConnection $db): void
    {
        // Até o clube decidir: uma semana à frente, duas reservas por vez, cancelar até 2 horas antes.
        $db->insert('reservas_regras', ['id' => 1, 'dias_de_antecedencia' => 7, 'reservas_por_associado' => 2, 'cancelar_ate_horas' => 2]);
    }
};
