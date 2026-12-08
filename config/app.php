<?php

declare(strict_types=1);

/**
 * Configuração geral da aplicação (data-driven: comportamento vem de dados).
 */
return [
    'name'  => env('APP_NAME', 'Harmonia Tênis Clube'),
    'env'   => env('APP_ENV', 'production'),
    'debug' => (bool) env('APP_DEBUG', false),

    // Fuso do clube: rege prazos de inscrição e os horários mostrados nas telas.
    'timezone' => env('APP_TIMEZONE', 'America/Sao_Paulo'),

    // Proxies confiáveis (IPs separados por vírgula). Só deles se aceita o endereço
    // do visitante informado em X-Forwarded-For.
    'proxies' => env('APP_PROXIES', ''),
];
