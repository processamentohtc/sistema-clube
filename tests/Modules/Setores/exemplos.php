<?php

declare(strict_types=1);

/**
 * Um envio VÁLIDO por rota de escrita deste módulo: [conta que age, campos]. Cada campo é
 * atacado sozinho por EntradasHostisTest (ADR 0006).
 */
return [
    'POST /gestao/setores' => ['admin@clube.test', ['nome' => "Exemplo D'Ávila"]],
    'POST /gestao/setores/{id:\d+}' => ['admin@clube.test', ['nome' => "Exemplo D'Ávila"]],
    'POST /gestao/setores/{id:\d+}/excluir' => ['admin@clube.test', []],
];
