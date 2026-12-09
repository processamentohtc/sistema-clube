<?php

declare(strict_types=1);

/**
 * Um envio VÁLIDO por rota de escrita deste módulo: [conta que age, campos]. Cada campo é
 * atacado sozinho por EntradasHostisTest (ADR 0006). A reserva 1 é a do associado de
 * demonstração, amanhã às 9h, na Quadra 1.
 */
$depoisDeAmanha = (new DateTimeImmutable('+2 days'))->format('Y-m-d');

return [
    'POST /portal/reservas' => ['carlos@clube.test', ['quadra' => '1', 'inicio' => $depoisDeAmanha . 'T08:00']],
    'POST /portal/reservas/{id:\d+}/cancelar' => ['carlos@clube.test', []],
    'POST /gestao/reservas' => ['admin@clube.test', ['quadra' => '1', 'inicio' => $depoisDeAmanha . 'T10:00', 'associado_id' => '1']],
    'POST /gestao/reservas/{id:\d+}/cancelar' => ['admin@clube.test', ['justificativa' => 'O associado ligou desistindo.']],
    'POST /gestao/reservas/bloquear' => ['admin@clube.test', [
        'quadra' => '3',
        'dia' => $depoisDeAmanha,
        'de' => '8h',
        'ate' => '9h30',
        'motivo' => "Aula do D'Ávila",
    ]],
    'POST /gestao/reservas/regras' => ['admin@clube.test', ['dias_de_antecedencia' => '10', 'reservas_por_associado' => '3', 'cancelar_ate_horas' => '4']],
];
