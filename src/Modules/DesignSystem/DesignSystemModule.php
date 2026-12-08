<?php

declare(strict_types=1);

namespace Clube\Modules\DesignSystem;

use Clube\Kernel\Config\Config;
use Clube\Kernel\Events\EventDispatcher;
use Clube\Kernel\Http\RouteCollector;
use Clube\Kernel\Module\Modulo;
use Clube\Modules\DesignSystem\Presentation\DesignSystemController;
use Psr\Container\ContainerInterface;

/**
 * Página com todos os componentes das telas, para ver, copiar e testar. Só existe em
 * desenvolvimento: em produção a rota nem é registrada. Guia: framework-docs/design-system.md.
 */
final class DesignSystemModule extends Modulo
{
    public function register(
        RouteCollector $routes,
        EventDispatcher $events,
        ContainerInterface $container,
    ): void {
        if (in_array($container->get(Config::class)->get('app.env'), ['local', 'testing'], true)) {
            $routes->get('/design-system', [DesignSystemController::class, 'index'], [
                'public' => true,
                'auditoria' => ['Acesso', 'Abriu a página do design system.'],
            ]);
        }
    }
}
