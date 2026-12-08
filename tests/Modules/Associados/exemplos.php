<?php

declare(strict_types=1);

/**
 * Um envio VÁLIDO por rota de escrita deste módulo: [conta que age, campos]. Cada campo é
 * atacado sozinho por EntradasHostisTest (ADR 0006).
 */
$associado = [
    'nome' => 'Ana Souza',
    'cpf' => '168.995.350-09',
    'email' => 'ana@exemplo.com',
    'telefone' => '11988880000',
    'categoria_id' => '1',
    'dep_nome' => ['Pedro Souza', ''],
    'dep_parentesco' => ['Filho', ''],
];

return [
    'POST /associados' => ['admin@clube.test', $associado + ['consentimento' => '1']],
    'POST /associados/{id:\d+}' => ['admin@clube.test', ['cpf' => '529.982.247-25', 'situacao' => 'ativo'] + $associado],
    'POST /associados/{id:\d+}/excluir' => ['admin@clube.test', ['justificativa' => 'Pediu desligamento por carta.']],
];
