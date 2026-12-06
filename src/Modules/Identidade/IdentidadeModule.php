<?php

declare(strict_types=1);

namespace Clube\Modules\Identidade;

use Clube\Kernel\Events\EventDispatcher;
use Clube\Kernel\Http\RouteCollector;
use Clube\Kernel\Module\ModuleInterface;
use Clube\Modules\Identidade\Presentation\LoginController;
use Psr\Container\ContainerInterface;

/**
 * Módulo de identidade e acesso: telas de entrar/sair. A verificação em si
 * (sessão, RBAC) vive no kernel; aqui ficam apenas as telas públicas.
 */
final class IdentidadeModule implements ModuleInterface
{
    public function name(): string
    {
        return 'Identidade';
    }

    public function register(
        RouteCollector $routes,
        EventDispatcher $events,
        ContainerInterface $container,
    ): void {
        $routes->get('/entrar', [LoginController::class, 'mostrar'], ['public' => true]);
        $routes->post('/entrar', [LoginController::class, 'entrar'], ['public' => true]);
        $routes->get('/sair', [LoginController::class, 'sair'], ['public' => true]);
    }
}
