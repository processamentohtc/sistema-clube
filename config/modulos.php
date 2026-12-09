<?php

declare(strict_types=1);

/**
 * Os módulos LIGADOS, um por linha. Apagar uma linha some com as telas do módulo e não
 * afeta os outros nem os dados dele. O comando modulo:criar acrescenta a linha sozinho.
 */
return [
    \Clube\Modules\Site\SiteModule::class,
    \Clube\Modules\Identidade\IdentidadeModule::class,
    \Clube\Modules\Associados\AssociadosModule::class,
    \Clube\Modules\Portal\PortalModule::class,
    \Clube\Modules\Eventos\EventosModule::class,
    \Clube\Modules\Inscricoes\InscricoesModule::class,
    \Clube\Modules\Pagamentos\PagamentosModule::class,
    \Clube\Modules\Auditoria\AuditoriaModule::class,
    \Clube\Modules\Api\ApiModule::class,
    \Clube\Modules\Hello\HelloModule::class,
    \Clube\Modules\DesignSystem\DesignSystemModule::class,
    \Clube\Modules\Setores\SetoresModule::class,
    \Clube\Modules\Mensalidades\MensalidadesModule::class,
    \Clube\Modules\Legado\LegadoModule::class,
    \Clube\Modules\Tarefas\TarefasModule::class,
    \Clube\Modules\Quadras\QuadrasModule::class,
    \Clube\Modules\Reservas\ReservasModule::class,
];
