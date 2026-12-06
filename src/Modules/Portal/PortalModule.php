<?php

declare(strict_types=1);

namespace Clube\Modules\Portal;

use Clube\Kernel\Events\EventDispatcher;
use Clube\Kernel\Http\RouteCollector;
use Clube\Kernel\Module\ModuleInterface;
use Clube\Modules\Portal\Presentation\PortalController;
use Psr\Container\ContainerInterface;

/**
 * Portal do associado: área EXTERNA autenticada, isolada da área interna.
 * Rotas declaram area 'portal' — só usuários vinculados a um associado entram,
 * e cada um vê apenas os próprios dados (escopo por dono). Ver doc 10.
 */
final class PortalModule implements ModuleInterface
{
    public function name(): string
    {
        return 'Portal';
    }

    public function register(
        RouteCollector $routes,
        EventDispatcher $events,
        ContainerInterface $container,
    ): void {
        $routes->get('/portal', [PortalController::class, 'painel'], ['area' => 'portal']);
        $routes->get('/portal/meus-dados.json', [PortalController::class, 'exportar'], ['area' => 'portal']);
    }
}
