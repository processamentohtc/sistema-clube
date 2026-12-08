<?php

declare(strict_types=1);

use Clube\Kernel\Database\Esquema;
use Clube\Kernel\Database\Migration;
use Clube\Kernel\Database\Tabela;
use Clube\Shared\TextoDeBusca;
use Doctrine\DBAL\Connection as DbalConnection;

return new class () extends Migration {
    public function estrutura(Esquema $esquema): void
    {
        $esquema->alterar('eventos', static function (Tabela $t): void {
            $t->texto('busca', 320, padrao: ''); // título e local, sem acento nem maiúscula
        });
    }

    public function dados(DbalConnection $db): void
    {
        foreach ($db->fetchAllAssociative('SELECT id, titulo, local FROM eventos') as $evento) {
            $db->update(
                'eventos',
                ['busca' => TextoDeBusca::de((string) $evento['titulo'], (string) $evento['local'])],
                ['id' => $evento['id']],
            );
        }
    }
};
