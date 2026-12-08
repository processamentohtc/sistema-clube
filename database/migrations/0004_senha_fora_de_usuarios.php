<?php

declare(strict_types=1);

use Clube\Kernel\Database\Esquema;
use Clube\Kernel\Database\Migration;
use Clube\Kernel\Database\Tabela;

/**
 * A senha passou a ser uma credencial como as outras (0003).
 */
return new class () extends Migration {
    public function estrutura(Esquema $esquema): void
    {
        $esquema->alterar('usuarios', static function (Tabela $t): void {
            $t->removerColuna('senha_hash');
        });
    }
};
