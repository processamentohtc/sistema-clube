<?php

declare(strict_types=1);

/**
 * Um envio VÁLIDO por rota de escrita deste módulo: [conta que age, campos]. Cada campo é
 * atacado sozinho por EntradasHostisTest (ADR 0006).
 */
return [
    'POST /gestao/quadras' => ['admin@clube.test', ['nome' => "Exemplo D'Ávila", 'descricao' => 'Saibro <coberta>', 'abre' => '7h', 'fecha' => '22h', 'duracao' => '60', 'aceita_reservas' => '1']],
    'POST /gestao/quadras/{id:\d+}' => ['admin@clube.test', ['nome' => "Exemplo D'Ávila", 'descricao' => 'Saibro <coberta>', 'abre' => '7h', 'fecha' => '22h', 'duracao' => '60', 'aceita_reservas' => '1']],
    'POST /gestao/quadras/{id:\d+}/excluir' => ['admin@clube.test', []],
];
