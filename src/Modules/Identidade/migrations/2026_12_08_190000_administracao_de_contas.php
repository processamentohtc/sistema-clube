<?php

declare(strict_types=1);

use Clube\Kernel\Database\Esquema;
use Clube\Kernel\Database\Migration;
use Clube\Kernel\Database\Tabela;
use Clube\Shared\TextoDeBusca;
use Doctrine\DBAL\Connection as DbalConnection;

/**
 * Busca de contas pela tela e links para a pessoa criar a própria senha.
 */
return new class () extends Migration {
    public function estrutura(Esquema $esquema): void
    {
        $esquema->alterar('usuarios', static function (Tabela $t): void {
            $t->texto('busca', 400, padrao: ''); // nome e e-mail, sem acento nem maiúscula
        });

        $esquema->criar('links_de_senha', static function (Tabela $t): void {
            $t->referencia('usuario_id', 'usuarios', excluirJunto: true);
            $t->texto('resumo', 64); // SHA-256 do código; o código não é guardado
            $t->dataHora('valido_ate');
            $t->chavePrimaria('usuario_id'); // um por pessoa: o novo substitui o anterior
            $t->unico('resumo');
        });
    }

    public function dados(DbalConnection $db): void
    {
        foreach ($db->fetchAllAssociative('SELECT id, nome, email FROM usuarios') as $usuario) {
            $db->update('usuarios', ['busca' => TextoDeBusca::de($usuario['nome'], $usuario['email'])], ['id' => $usuario['id']]);
        }
    }
};
