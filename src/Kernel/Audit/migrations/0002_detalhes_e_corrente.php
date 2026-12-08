<?php

declare(strict_types=1);

use Clube\Kernel\Audit\Corrente;
use Clube\Kernel\Database\Esquema;
use Clube\Kernel\Database\Migration;
use Clube\Kernel\Database\Tabela;
use Clube\Shared\TextoDeBusca;
use Doctrine\DBAL\Connection as DbalConnection;

/**
 * Registro afetado, antes e depois, justificativa e a corrente que denuncia adulteração
 * (ADR 0015). Os registros antigos entram na corrente: daqui em diante, um sem número é falso.
 */
return new class () extends Migration {
    public function estrutura(Esquema $esquema): void
    {
        $esquema->alterar('registros_auditoria', static function (Tabela $t): void {
            $t->inteiro('numero', opcional: true); // posição na corrente, sem falhas
            $t->texto('origem', 20, opcional: true);
            $t->logico('sensivel', padrao: false);
            $t->texto('registro_tipo', 60, opcional: true);
            $t->texto('registro_id', 60, opcional: true);
            $t->texto('registro_nome', 190, opcional: true);
            $t->texto('registro_endereco', 190, opcional: true);
            $t->textoLongo('mudancas', opcional: true); // lista de {campo, antes, depois}
            $t->textoLongo('justificativa', opcional: true);
            $t->textoLongo('busca', opcional: true); // sem acento nem maiúscula
            $t->texto('resumo', 64, opcional: true); // SHA-256 deste registro com o do anterior
            $t->removerColuna('alvo'); // nunca foi preenchida
            $t->unico('numero');
            $t->indice('registro_tipo', 'registro_id');
        });

        $esquema->criar('trilha_estado', static function (Tabela $t): void { // uma linha só
            $t->inteiro('id');
            $t->inteiro('numero');
            $t->texto('resumo', 64);
            $t->chavePrimaria('id');
        });
        $esquema->criar('trilha_descartes', static function (Tabela $t): void {
            $t->id();
            $t->texto('feito_em', 32);
            $t->inteiro('ate_numero'); // último registro descartado
            $t->texto('resumo', 64);   // dele: é onde a corrente recomeça
            $t->inteiro('quantidade');
            $t->texto('anteriores_a', 32);
        });
        $esquema->criar('trilha_conferencias', static function (Tabela $t): void {
            $t->id();
            $t->texto('feita_em', 32);
            $t->logico('integra');
            $t->inteiro('conferidos');
            $t->inteiro('ate_numero');
            $t->texto('resumo', 64);
            $t->textoLongo('problema', opcional: true);
        });
    }

    public function dados(DbalConnection $db): void
    {
        $numero = 0;
        $resumo = Corrente::INICIO;
        foreach ($db->fetchFirstColumn('SELECT id FROM registros_auditoria ORDER BY id') as $id) {
            $antigo = $db->fetchAssociative('SELECT * FROM registros_auditoria WHERE id = ?', [$id]);
            if ($antigo === false) {
                continue;
            }
            $antigo['numero'] = ++$numero;
            $antigo['busca'] = TextoDeBusca::de((string) $antigo['usuario'], (string) $antigo['descricao']);
            $resumo = Corrente::resumo($resumo, $antigo);
            $db->update('registros_auditoria', ['numero' => $numero, 'busca' => $antigo['busca'], 'resumo' => $resumo], ['id' => $id]);
        }
        $db->insert('trilha_estado', ['id' => 1, 'numero' => $numero, 'resumo' => $resumo]);
    }
};
