<?php

declare(strict_types=1);

/**
 * Um envio VÁLIDO por rota de escrita deste módulo: [conta que age, campos]. Cada campo é
 * atacado sozinho por EntradasHostisTest (ADR 0006).
 */
return [
    'POST /gestao/eventos/{id:\d+}/convite' => ['admin@clube.test', []],
    'POST /portal/eventos/{id:\d+}/inscrever' => ['carlos@clube.test', []],
    'POST /portal/inscricoes/{id:\d+}/cancelar' => ['carlos@clube.test', []],
    'POST /convite/{token:[A-Za-z0-9_]+}' => [null, [
        'nome' => "Joana D'Ávila",
        'email' => 'joana@exemplo.com',
        'telefone' => '(11) 98888-0000',
        'consentimento' => '1',
    ]],
];
