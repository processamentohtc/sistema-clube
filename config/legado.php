<?php

declare(strict_types=1);

/**
 * Ligação com o sistema em Delphi, que controla as mensalidades (ADR 0009).
 *
 * fonte: 'nenhuma' (padrão: nada sobre mensalidades aparece) ou 'simulada' (dados fictícios,
 * aceita SOMENTE em APP_ENV=local/testing). A real entra aqui quando for contratada.
 */
return [
    'fonte' => env('LEGADO_FONTE', 'nenhuma'),
    'arquivo_do_simulador' => '', // vazio: storage/legado-simulado.json
];
