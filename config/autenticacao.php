<?php

declare(strict_types=1);

use Clube\Modules\Identidade\Infrastructure\MeioSenha;

/**
 * Como as pessoas provam quem são (ADR 0008).
 */
return [
    // Meios ligados, na ordem em que aparecem na tela de entrada. Um meio novo é uma
    // classe que implementa MeioDeAutenticacao, incluída aqui; nada mais muda.
    'meios' => [
        MeioSenha::class,
    ],

    // Papéis que precisam de um segundo meio para entrar, pelo nome (ex.: 'Administrador').
    // ATENÇÃO: quem tiver o papel e nenhum segundo meio cadastrado NÃO consegue entrar.
    // Hoje só existe a senha; deixe vazio até haver outro meio ligado e cadastrado.
    'segundo_fator' => [
        'papeis' => [],
    ],

    // Meios aceitos para confirmar a identidade antes de uma ação sensível (ADR 0012),
    // por ordem de preferência. Vale o primeiro que a pessoa tiver.
    'confirmacao' => [MeioSenha::NOME],

    // Sem uso por este tempo, a pessoa precisa entrar de novo. Cinco minutos antes, a tela pergunta se
    // ela quer continuar (WCAG 2.2.1).
    'sessao_minutos' => 120,

    /*
     * Limite de tentativas, em uma janela de tempo.
     *
     * por_conta: mesma conta, vinda do mesmo endereço. Contar junto com o endereço
     * impede que um estranho bloqueie a conta de outra pessoa.
     * por_endereco: todas as contas a partir do mesmo endereço. É alto porque muita
     * gente entra pela mesma rede do clube.
     */
    'tentativas' => [
        'por_conta' => 5,
        'por_endereco' => 50,
        'janela_segundos' => 900,
    ],
];
