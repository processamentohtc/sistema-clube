<?php

declare(strict_types=1);

/**
 * Configuração geral da aplicação (data-driven: comportamento vem de dados).
 */
return [
    'name'  => env('APP_NAME', 'Harmonia Tênis Clube'),
    'env'   => env('APP_ENV', 'production'),
    // Detalhes de erro na tela: nunca em produção, nem por engano.
    'debug' => (bool) env('APP_DEBUG', false) && env('APP_ENV', 'production') !== 'production',

    // Endereço na internet, como https://sistema.clube.com.br. Com https, o sistema só atende por ele.
    'url' => env('APP_URL', ''),

    // Fuso do clube: rege prazos de inscrição e os horários mostrados nas telas.
    'timezone' => env('APP_TIMEZONE', 'America/Sao_Paulo'),

    // Proxies confiáveis (IPs separados por vírgula). Só deles se aceita o endereço
    // do visitante informado em X-Forwarded-For.
    'proxies' => env('APP_PROXIES', ''),

    // De onde a área da equipe pode ser aberta, como "192.168.0.0/24, 10.8.0.0/16". Vazio: de
    // qualquer lugar. O portal e as páginas públicas não mudam.
    'rede_interna' => env('APP_REDE_INTERNA', ''),
];
