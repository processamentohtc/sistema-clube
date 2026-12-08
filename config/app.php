<?php

declare(strict_types=1);

use Clube\Modules\Api\ApiModule;
use Clube\Modules\Associados\AssociadosModule;
use Clube\Modules\Auditoria\AuditoriaModule;
use Clube\Modules\DesignSystem\DesignSystemModule;
use Clube\Modules\Eventos\EventosModule;
use Clube\Modules\Hello\HelloModule;
use Clube\Modules\Identidade\IdentidadeModule;
use Clube\Modules\Inscricoes\InscricoesModule;
use Clube\Modules\Pagamentos\PagamentosModule;
use Clube\Modules\Portal\PortalModule;
use Clube\Modules\Site\SiteModule;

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

    /**
     * Módulos (bounded contexts) carregados. Adicionar um módulo aqui é tudo
     * o que o núcleo precisa saber — ele nunca conhece o módulo pelo nome no código.
     * Remover da lista desativa o módulo sem afetar o núcleo nem os demais.
     */
    'modules' => [
        SiteModule::class,
        IdentidadeModule::class,
        AssociadosModule::class,
        PortalModule::class,
        EventosModule::class,
        InscricoesModule::class,
        PagamentosModule::class,
        AuditoriaModule::class,
        ApiModule::class,
        HelloModule::class,
        DesignSystemModule::class,
    ],
];
