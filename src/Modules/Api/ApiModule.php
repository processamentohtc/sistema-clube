<?php

declare(strict_types=1);

namespace Clube\Modules\Api;

use Clube\Kernel\Events\EventDispatcher;
use Clube\Kernel\Http\RouteCollector;
use Clube\Kernel\Module\Modulo;
use Clube\Modules\Api\Presentation\AssociadosApiController;
use Psr\Container\ContainerInterface;

/**
 * API de integração (máquina-a-máquina). Rotas na área 'api': exigem token
 * Bearer, acesso operacional e permissão RBAC; negação responde em JSON.
 * É a fundação da integração futura com outro sistema (ver doc 16).
 */
final class ApiModule extends Modulo
{
    public function register(
        RouteCollector $routes,
        EventDispatcher $events,
        ContainerInterface $container,
    ): void {
        $routes->get('/api/v1/associados', [AssociadosApiController::class, 'index'], [
            'area' => 'api', 'permission' => 'associados.ver',
            'auditoria' => ['Consulta de dados pessoais', 'Consultou a lista de associados pela API.'],
        ]);
        $routes->get('/api/v1/associados/{id:\d+}', [AssociadosApiController::class, 'ver'], [
            'area' => 'api', 'permission' => 'associados.ver',
            'auditoria' => ['Consulta de dados pessoais', 'Consultou um associado pela API.', 'Associado'],
        ]);
    }
}
