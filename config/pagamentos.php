<?php

declare(strict_types=1);

/**
 * Pagamento online da taxa de evento.
 *
 * provedor: 'nenhum' (padrão: pagamento online desligado) ou 'simulado'
 * (aceito SOMENTE em APP_ENV=local/testing — nenhum dinheiro é movimentado).
 * O provedor real entra aqui quando for contratado (ver ADR 0004).
 *
 * segredo: assina os avisos de pagamento. Vem sempre do ambiente, nunca do código.
 */
return [
    'provedor' => env('PAGAMENTO_PROVEDOR', 'nenhum'),
    'segredo'  => env('PAGAMENTO_SEGREDO', ''),
];
