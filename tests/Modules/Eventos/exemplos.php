<?php

declare(strict_types=1);

/**
 * Um envio VÁLIDO por rota de escrita deste módulo: [conta que age, campos]. Cada campo é
 * atacado sozinho por EntradasHostisTest (ADR 0006).
 */
$evento = [
    'titulo' => 'Aulão de saque',
    'descricao' => "Primeira linha\nSegunda linha",
    'local' => 'Quadra 2',
    'inicio_em' => '2099-03-10T09:00',
    'inscricoes_ate' => '2099-03-01T18:00',
    'vagas' => '20',
    'taxa_associado' => '1.250,50',
    'taxa_convidado' => '80',
    'situacao' => 'publicado',
];

return [
    'POST /gestao/eventos' => ['admin@clube.test', $evento],
    'POST /gestao/eventos/{id:\d+}' => ['admin@clube.test', $evento],
    'POST /gestao/eventos/{id:\d+}/publicar' => ['admin@clube.test', []],
    'POST /gestao/eventos/{id:\d+}/cancelar' => ['admin@clube.test', ['justificativa' => 'Previsão de chuva forte.']],
    'POST /gestao/eventos/{id:\d+}/excluir' => ['admin@clube.test', ['justificativa' => 'Cadastrado por engano.']],
];
