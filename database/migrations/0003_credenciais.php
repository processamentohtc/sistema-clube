<?php

declare(strict_types=1);

use Clube\Kernel\Database\Carimbo;
use Clube\Kernel\Database\Esquema;
use Clube\Kernel\Database\Migration;
use Clube\Kernel\Database\Tabela;
use Doctrine\DBAL\Connection;

/**
 * Uma pessoa, vários meios de entrar (ADR 0008). As senhas são copiadas para cá; a
 * coluna antiga sai na migration seguinte, depois da cópia garantida.
 */
return new class () extends Migration {
    public function estrutura(Esquema $esquema): void
    {
        $esquema->criar('credenciais', static function (Tabela $t): void {
            $t->id();
            $t->referencia('usuario_id', 'usuarios', excluirJunto: true);
            $t->texto('meio', 30);           // nome do MeioDeAutenticacao
            $t->texto('identificador', 190); // único no meio; na senha, o próprio id do usuário
            $t->textoLongo('segredo');       // hash da senha, chave pública... nunca o segredo em si
            $t->dataHora('criada_em');
            $t->dataHora('ultimo_uso_em', opcional: true);
            $t->dataHora('revogada_em', opcional: true);
            $t->unico('meio', 'identificador');
        });

        $esquema->alterar('usuarios', static function (Tabela $t): void {
            $t->inteiro('versao_sessao', padrao: 1); // muda para encerrar todas as sessões da pessoa
        });
    }

    public function dados(Connection $db): void
    {
        foreach ($db->fetchAllAssociative('SELECT id, senha_hash FROM usuarios') as $usuario) {
            $db->insert('credenciais', [
                'usuario_id' => $usuario['id'],
                'meio' => 'senha',
                'identificador' => (string) $usuario['id'],
                'segredo' => $usuario['senha_hash'],
                'criada_em' => Carimbo::gravar(new \DateTimeImmutable('now')),
            ]);
        }
    }
};
