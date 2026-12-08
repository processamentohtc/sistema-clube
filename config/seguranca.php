<?php

declare(strict_types=1);

/**
 * Limites e cabeçalhos de proteção (ADR 0006).
 */
return [
    // Maior requisição aceita. Formulários de texto ficam muito abaixo disso.
    // Quando houver envio de arquivos, a rota deles terá limite próprio.
    'corpo_maximo_bytes' => 1_048_576,

    // Sites externos para onde um formulário pode levar a pessoa, além deste.
    // O provedor de pagamento real entra aqui (ex.: 'https://checkout.provedor.com').
    'destinos_de_formulario' => [],

    // Inscrições de convidado por endereço de internet. É folgado porque várias
    // pessoas podem se inscrever pela mesma rede.
    'inscricoes_publicas' => [
        'limite' => 30,
        'janela_segundos' => 3600,
    ],
];
