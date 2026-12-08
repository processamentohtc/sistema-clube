<?php

declare(strict_types=1);

use Clube\Kernel\Database\Carimbo;
use Clube\Kernel\Database\Esquema;
use Clube\Kernel\Database\Migration;
use Clube\Kernel\Database\Tabela;
use Clube\Shared\TextoDeBusca;
use Doctrine\DBAL\Connection as DbalConnection;

/**
 * Setores, com os que o clube tem hoje. A equipe cria outros pela tela.
 */
return new class () extends Migration {
    public function estrutura(Esquema $esquema): void
    {
        $esquema->criar('setores', static function (Tabela $t): void {
            $t->id();
            $t->texto('nome', 120);
            $t->texto('busca', 120); // o nome sem acento nem maiúscula
            $t->texto('nome_ativo', 120, opcional: true); // igual a busca; nulo quando excluído
            $t->dataHora('criado_em');
            $t->dataHora('excluido_em', opcional: true);
            $t->indice('busca');
            $t->unico('nome_ativo');
        });
    }

    public function dados(DbalConnection $db): void
    {
        $agora = Carimbo::gravar(new \DateTimeImmutable());
        foreach (['Secretaria', 'Portaria', 'Limpeza', 'Cozinha', 'Bar', 'Manutenção', 'Quadras'] as $nome) {
            $busca = TextoDeBusca::de($nome);
            $db->insert('setores', ['nome' => $nome, 'busca' => $busca, 'nome_ativo' => $busca, 'criado_em' => $agora]);
        }
    }
};
