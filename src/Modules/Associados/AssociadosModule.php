<?php

declare(strict_types=1);

namespace Clube\Modules\Associados;

use Clube\Kernel\Events\EventDispatcher;
use Clube\Kernel\Http\RouteCollector;
use Clube\Kernel\Module\ModuleInterface;
use Clube\Kernel\Support\ItemDeMenu;
use Clube\Kernel\Support\Navegacao;
use Clube\Modules\Associados\Presentation\AssociadoController;
use Psr\Container\ContainerInterface;

/**
 * Módulo Associados: cadastro central do clube. Todas as rotas são privadas,
 * com permissões declaradas (namespace 'associados.*') — ver doc 08.
 */
final class AssociadosModule implements ModuleInterface
{
    public function name(): string
    {
        return 'Associados';
    }

    public function register(
        RouteCollector $routes,
        EventDispatcher $events,
        ContainerInterface $container,
    ): void {
        $menu = $container->get(Navegacao::class);
        $menu->adicionar(Navegacao::EQUIPE, new ItemDeMenu('Associados', '/associados', 'associados', 10, 'associados.ver'));

        $routes->get('/associados', [AssociadoController::class, 'index'], ['permission' => 'associados.ver']);
        $routes->get('/associados/novo', [AssociadoController::class, 'novo'], ['permission' => 'associados.criar']);
        $routes->post('/associados', [AssociadoController::class, 'salvar'], ['permission' => 'associados.criar']);
        $routes->get('/associados/{id:\d+}', [AssociadoController::class, 'ver'], ['permission' => 'associados.ver']);
        $routes->get('/associados/{id:\d+}/exportar', [AssociadoController::class, 'exportar'], ['permission' => 'associados.ver']);
        $routes->get('/associados/{id:\d+}/editar', [AssociadoController::class, 'editar'], ['permission' => 'associados.editar']);
        $routes->post('/associados/{id:\d+}', [AssociadoController::class, 'atualizar'], ['permission' => 'associados.editar']);
        $routes->post('/associados/{id:\d+}/excluir', [AssociadoController::class, 'excluir'], ['permission' => 'associados.excluir']);
    }
}
