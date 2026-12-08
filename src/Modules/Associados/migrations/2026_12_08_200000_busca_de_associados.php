<?php

declare(strict_types=1);

use Clube\Kernel\Database\Esquema;
use Clube\Kernel\Database\Migration;
use Clube\Kernel\Database\Tabela;
use Clube\Shared\TextoDeBusca;
use Doctrine\DBAL\Connection as DbalConnection;

/**
 * Achar um associado pelo que a pessoa diz no balcão: nome, CPF, telefone, e-mail ou dependente.
 */
return new class () extends Migration {
    public function estrutura(Esquema $esquema): void
    {
        $esquema->alterar('associados', static function (Tabela $t): void {
            $t->textoLongo('busca', opcional: true); // começa pelo nome: serve também para ordenar
        });
    }

    public function dados(DbalConnection $db): void
    {
        foreach ($db->fetchAllAssociative('SELECT id, nome, cpf, email, telefone FROM associados') as $a) {
            $cpf = (string) $a['cpf'];
            $telefone = (string) $a['telefone'];
            $db->update('associados', ['busca' => TextoDeBusca::de(
                (string) $a['nome'],
                $cpf,
                (string) preg_replace('/^(\d{3})(\d{3})(\d{3})(\d{2})$/', '$1.$2.$3-$4', $cpf),
                (string) $a['email'],
                $telefone,
                (string) preg_replace('/\D/', '', $telefone),
                ...array_map(strval(...), $db->fetchFirstColumn('SELECT nome FROM dependentes WHERE associado_id = ? ORDER BY id', [$a['id']])),
            )], ['id' => $a['id']]);
        }
    }
};
