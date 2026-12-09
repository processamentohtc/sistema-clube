<?php

declare(strict_types=1);

/**
 * Envio de e-mail (ADR 0021). Precisa também de APP_URL, para os links.
 *
 * dsn: vazio (desligado), 'arquivo' (guarda em storage/correio; só em desenvolvimento) ou o servidor:
 * smtp://usuario:senha@servidor:587. Caracteres especiais da senha vão codificados (@ vira %40).
 */
return [
    'dsn' => env('CORREIO_DSN', ''),
    'remetente' => env('CORREIO_REMETENTE', ''),
    'pasta' => '', // vazio: storage/correio
];
