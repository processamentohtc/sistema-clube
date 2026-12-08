<?php

declare(strict_types=1);

namespace Clube\Modules\Site;

use Clube\Kernel\Events\EventDispatcher;
use Clube\Kernel\Http\RouteCollector;
use Clube\Kernel\Module\Modulo;
use Clube\Modules\Site\Presentation\SiteController;
use Psr\Container\ContainerInterface;

/**
 * Páginas públicas institucionais (sem login) — ver doc 10 §0.
 * Hoje: a página inicial e a Política de Privacidade (exigência de LGPD, doc 15 §7).
 */
final class SiteModule extends Modulo
{
    public function register(
        RouteCollector $routes,
        EventDispatcher $events,
        ContainerInterface $container,
    ): void {
        $routes->get('/', [SiteController::class, 'inicio'], [
            'public' => true,
            'auditoria' => ['Acesso', 'Abriu a página inicial.'],
        ]);
        $routes->get('/privacidade', [SiteController::class, 'privacidade'], [
            'public' => true,
            'auditoria' => ['Acesso', 'Abriu a Política de Privacidade.'],
        ]);
    }
}
