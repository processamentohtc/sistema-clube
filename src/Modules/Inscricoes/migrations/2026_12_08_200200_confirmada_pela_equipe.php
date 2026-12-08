<?php

declare(strict_types=1);

use Clube\Kernel\Database\Esquema;
use Clube\Kernel\Database\Migration;
use Clube\Kernel\Database\Tabela;

/**
 * A secretaria confirma quem acertou a taxa fora do pagamento online. Guardar quando serve
 * também para perceber quem, depois disso, ainda pagou pelo site.
 */
return new class () extends Migration {
    public function estrutura(Esquema $esquema): void
    {
        $esquema->alterar('inscricoes', static function (Tabela $t): void {
            $t->dataHora('confirmada_pela_equipe_em', opcional: true);
        });
    }
};
