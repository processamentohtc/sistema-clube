<?php

declare(strict_types=1);

use Clube\Kernel\Database\Esquema;
use Clube\Kernel\Database\Migration;
use Clube\Kernel\Database\Tabela;

/**
 * Base do sistema: acesso, associados, eventos, inscrições e pagamentos.
 */
return new class () extends Migration {
    public function estrutura(Esquema $esquema): void
    {
        $this->associados($esquema);
        $this->acesso($esquema);
        $this->eventos($esquema);
        $this->pagamentos($esquema);
    }

    private function associados(Esquema $esquema): void
    {
        $esquema->criar('categorias_associacao', static function (Tabela $t): void {
            $t->id();
            $t->texto('nome', 100);
            $t->texto('descricao', 250, opcional: true);
            $t->logico('ativo', padrao: true);
            $t->unico('nome');
        });

        $esquema->criar('associados', static function (Tabela $t): void {
            $t->id();
            $t->texto('nome', 120);
            $t->texto('cpf', 11);
            $t->texto('email', 254, opcional: true);
            $t->texto('telefone', 30, opcional: true);
            $t->referencia('categoria_id', 'categorias_associacao', opcional: true);
            $t->texto('situacao', 20, padrao: 'ativo');      // ativo | inadimplente | suspenso
            $t->dataHora('consentimento_em', opcional: true); // LGPD: quando consentiu
            $t->dataHora('criado_em');
            $t->dataHora('excluido_em', opcional: true);      // exclusão lógica: preserva o histórico
            $t->unico('cpf');
            $t->indice('excluido_em');
        });

        $esquema->criar('dependentes', static function (Tabela $t): void {
            $t->id();
            $t->referencia('associado_id', 'associados', excluirJunto: true);
            $t->texto('nome', 120);
            $t->texto('parentesco', 120, opcional: true);
            $t->texto('nascimento', 10, opcional: true);
        });
    }

    private function acesso(Esquema $esquema): void
    {
        $esquema->criar('usuarios', static function (Tabela $t): void {
            $t->id();
            $t->texto('nome', 120);
            $t->texto('email', 254);
            $t->texto('senha_hash', 255);
            $t->logico('is_admin', padrao: false);
            $t->logico('operacional', padrao: true); // falso = usuário de portal, ligado a um associado
            $t->referencia('associado_id', 'associados', opcional: true);
            $t->logico('ativo', padrao: true);
            $t->dataHora('criado_em');
            $t->unico('email');
        });

        $esquema->criar('papeis', static function (Tabela $t): void {
            $t->id();
            $t->texto('nome', 100);
            $t->texto('descricao', 250, opcional: true);
            $t->unico('nome');
        });

        $esquema->criar('permissoes', static function (Tabela $t): void {
            $t->id();
            $t->texto('nome', 100);
            $t->texto('descricao', 250, opcional: true);
            $t->unico('nome');
        });

        $esquema->criar('papel_usuario', static function (Tabela $t): void {
            $t->referencia('papel_id', 'papeis', excluirJunto: true);
            $t->referencia('usuario_id', 'usuarios', excluirJunto: true);
            $t->chavePrimaria('papel_id', 'usuario_id');
        });

        $esquema->criar('permissao_papel', static function (Tabela $t): void {
            $t->referencia('permissao_id', 'permissoes', excluirJunto: true);
            $t->referencia('papel_id', 'papeis', excluirJunto: true);
            $t->chavePrimaria('permissao_id', 'papel_id');
        });

        // Só o hash do token é guardado, com um prefixo curto para reconhecê-lo.
        $esquema->criar('api_tokens', static function (Tabela $t): void {
            $t->id();
            $t->referencia('usuario_id', 'usuarios', excluirJunto: true);
            $t->texto('nome', 120);
            $t->texto('prefixo', 20);
            $t->texto('token_hash', 64);
            $t->dataHora('criado_em');
            $t->dataHora('ultimo_uso_em', opcional: true);
            $t->dataHora('revogado_em', opcional: true);
            $t->unico('token_hash');
        });

        // Limite de tentativas: a chave é um hash, sem e-mail nem endereço de internet.
        $esquema->criar('tentativas', static function (Tabela $t): void {
            $t->texto('marca', 32); // identifica a tentativa, para poder desfazê-la
            $t->texto('chave', 64);
            $t->inteiro('ocorrida_em'); // segundos desde 1970
            $t->chavePrimaria('marca', 'chave');
            $t->indice('chave', 'ocorrida_em');
        });
    }

    private function eventos(Esquema $esquema): void
    {
        $esquema->criar('eventos', static function (Tabela $t): void {
            $t->id();
            $t->texto('titulo', 150);
            $t->textoLongo('descricao', opcional: true);
            $t->texto('local', 150, opcional: true);
            $t->dataHora('inicio_em');                       // hora do clube, como digitada
            $t->dataHora('inscricoes_ate', opcional: true);  // idem; nulo = até o início
            $t->inteiro('vagas', opcional: true);            // nulo = sem limite
            $t->inteiro('taxa_associado', padrao: 0);        // centavos
            $t->inteiro('taxa_convidado', padrao: 0);        // centavos
            $t->texto('situacao', 20, padrao: 'rascunho');   // rascunho | publicado | encerrado | cancelado
            $t->texto('token_convite', 64, opcional: true);  // link público para convidados
            $t->dataHora('criado_em');
            $t->dataHora('excluido_em', opcional: true);
            $t->unico('token_convite');
            $t->indice('situacao');
            $t->indice('inicio_em');
        });

        $esquema->criar('inscricoes', static function (Tabela $t): void {
            $t->id();
            $t->referencia('evento_id', 'eventos');
            $t->referencia('associado_id', 'associados', opcional: true); // nulo = convidado
            $t->inteiro('valor', padrao: 0);                  // centavos: taxa congelada no ato
            $t->texto('situacao', 20, padrao: 'pendente');    // pendente | confirmada | cancelada | lista_espera
            $t->texto('convidado_nome', 120, opcional: true);
            $t->texto('convidado_email', 254, opcional: true);
            $t->texto('convidado_telefone', 30, opcional: true);
            $t->dataHora('consentimento_em', opcional: true); // LGPD do convidado
            $t->texto('codigo', 64, opcional: true);          // endereço do comprovante do convidado
            $t->dataHora('criado_em');
            $t->dataHora('cancelado_em', opcional: true);
            $t->unico('codigo');
        });
    }

    private function pagamentos(Esquema $esquema): void
    {
        $esquema->criar('pagamentos', static function (Tabela $t): void {
            $t->id();
            $t->referencia('inscricao_id', 'inscricoes');
            $t->texto('referencia', 64);                    // nossa identificação junto ao provedor
            $t->inteiro('valor');                           // centavos
            $t->texto('situacao', 20, padrao: 'aguardando'); // aguardando | pago | recusado | cancelado
            // Repete a inscrição enquanto aguarda e fica nulo depois. Como não pode
            // repetir, há no máximo UMA cobrança em aberto por inscrição.
            $t->inteiro('em_aberto_de', opcional: true);
            $t->texto('provedor', 40);
            $t->texto('id_externo', 190, opcional: true);   // identificação no provedor
            $t->textoLongo('url_pagamento', opcional: true); // página do provedor (nunca guardamos cartão)
            $t->dataHora('criado_em');
            $t->dataHora('pago_em', opcional: true);
            $t->unico('referencia');
            $t->unico('em_aberto_de');
        });
    }
};
