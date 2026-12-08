<?php

declare(strict_types=1);

/**
 * Um envio VÁLIDO por rota de escrita deste módulo: [conta que age, campos]. Cada campo é
 * atacado sozinho por EntradasHostisTest (ADR 0006).
 */
return [
    'POST /entrar' => [null, ['meio' => 'senha', 'email' => 'ninguem@clube.test', 'senha' => 'errada', 'para' => '/portal']],
    'POST /entrar/continuar' => [null, ['meio' => 'senha', 'senha' => 'errada']],
    'POST /conta/senha' => ['carlos@clube.test', [
        'senha' => 'portal123',
        'senha_nova' => 'saque e voleio',
        'senha_repetida' => 'saque e voleio',
    ]],
];
