<?php

declare(strict_types=1);

namespace Clube\Modules\Eventos;

use Clube\Kernel\Events\EventDispatcher;
use Clube\Kernel\Http\RouteCollector;
use Clube\Kernel\Module\ModuleInterface;
use Clube\Kernel\Support\ItemDeMenu;
use Clube\Kernel\Support\Navegacao;
use Clube\Modules\Eventos\Presentation\EventoController;
use Clube\Modules\Eventos\Presentation\EventoPublicoController;
use Psr\Container\ContainerInterface;

/**
 * Módulo Eventos (Fase 2): base de Inscrições e taxa de evento.
 *
 * - Divulgação PÚBLICA (sem login, só publicados): /eventos e /eventos/{id}.
 * - GESTÃO interna (operacional, permissões 'eventos.*'): /gestao/eventos...
 *
 * Desligar este módulo (removê-lo de config/app.php) não afeta o núcleo nem os
 * demais — as duas áreas somem juntas.
 */
final class EventosModule implements ModuleInterface
{
    public function name(): string
    {
        return 'Eventos';
    }

    public function register(
        RouteCollector $routes,
        EventDispatcher $events,
        ContainerInterface $container,
    ): void {
        $menu = $container->get(Navegacao::class);
        $menu->adicionar(Navegacao::EQUIPE, new ItemDeMenu('Eventos', '/gestao/eventos', 'eventos', 20, 'eventos.ver'));

        // Divulgação pública (só leitura, sem dado pessoal).
        $routes->get('/eventos', [EventoPublicoController::class, 'index'], ['public' => true]);
        $routes->get('/eventos/{id:\d+}', [EventoPublicoController::class, 'ver'], ['public' => true]);

        // Gestão interna.
        $routes->get('/gestao/eventos', [EventoController::class, 'index'], ['permission' => 'eventos.ver']);
        $routes->get('/gestao/eventos/novo', [EventoController::class, 'novo'], ['permission' => 'eventos.criar']);
        $routes->post('/gestao/eventos', [EventoController::class, 'salvar'], ['permission' => 'eventos.criar']);
        $routes->get('/gestao/eventos/{id:\d+}', [EventoController::class, 'ver'], ['permission' => 'eventos.ver']);
        $routes->get('/gestao/eventos/{id:\d+}/editar', [EventoController::class, 'editar'], ['permission' => 'eventos.editar']);
        $routes->post('/gestao/eventos/{id:\d+}', [EventoController::class, 'atualizar'], ['permission' => 'eventos.editar']);
        $routes->post('/gestao/eventos/{id:\d+}/excluir', [EventoController::class, 'excluir'], ['permission' => 'eventos.excluir']);
    }
}
