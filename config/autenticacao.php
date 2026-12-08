<?php

declare(strict_types=1);

/**
 * Limite de tentativas de login, em uma janela de tempo.
 *
 * por_conta: mesma conta, vinda do mesmo endereço. Contar junto com o endereço
 * impede que um estranho bloqueie a conta de outra pessoa.
 * por_endereco: todas as contas a partir do mesmo endereço. É alto porque muita
 * gente entra pela mesma rede do clube.
 */
return [
    'tentativas' => [
        'por_conta' => 5,
        'por_endereco' => 50,
        'janela_segundos' => 900,
    ],
];
