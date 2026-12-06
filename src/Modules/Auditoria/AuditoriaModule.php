<?php

declare(strict_types=1);

namespace Clube\Modules\Auditoria;

use Clube\Kernel\Events\EventDispatcher;
use Clube\Kernel\Http\RouteCollector;
use Clube\Kernel\Module\ModuleInterface;
use Clube\Modules\Auditoria\Presentation\AuditoriaController;
use Psr\Container\ContainerInterface;

/**
 * Módulo Auditoria: consulta (somente leitura) da trilha gravada no banco
 * separado. A gravação é do núcleo (obrigatória/automática); este módulo só
 * apresenta. Rota interna, com permissão sensível 'auditoria.ver'.
 */
final class AuditoriaModule implements ModuleInterface
{
    public function name(): string
    {
        return 'Auditoria';
    }

    public function register(
        RouteCollector $routes,
        EventDispatcher $events,
        ContainerInterface $container,
    ): void {
        $routes->get('/auditoria', [AuditoriaController::class, 'index'], ['permission' => 'auditoria.ver']);
    }
}
