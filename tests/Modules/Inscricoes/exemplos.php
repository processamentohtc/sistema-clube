<?php

declare(strict_types=1);

/**
 * Um envio VÁLIDO por rota de escrita deste módulo: [conta que age, campos]. Cada campo é
 * atacado sozinho por EntradasHostisTest (ADR 0006).
 */
return [
    'POST /gestao/eventos/{id:\d+}/convite' => ['admin@clube.test', []],
    'POST /gestao/eventos/{id:\d+}/inscrever' => ['admin@clube.test', ['associado_id' => '1']],
    'POST /gestao/eventos/inscricao/{id:\d+}/confirmar' => ['admin@clube.test', ['justificativa' => 'Pagou em dinheiro na secretaria.']],
    'POST /gestao/eventos/inscricao/{id:\d+}/chamar' => ['admin@clube.test', []],
    'POST /gestao/eventos/inscricao/{id:\d+}/cancelar' => ['admin@clube.test', ['justificativa' => 'A pessoa ligou desistindo.']],
    'POST /portal/eventos/{id:\d+}/inscrever' => ['carlos@clube.test', []],
    'POST /portal/inscricoes/{id:\d+}/cancelar' => ['carlos@clube.test', []],
    'POST /convite/{token:[A-Za-z0-9_]+}' => [null, [
        'nome' => "Joana D'Ávila",
        'email' => 'joana@exemplo.com',
        'telefone' => '(11) 98888-0000',
        'consentimento' => '1',
    ]],
];
