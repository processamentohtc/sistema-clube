<?php

declare(strict_types=1);

namespace Clube\Modules\Identidade;

use Clube\Kernel\Events\EventDispatcher;
use Clube\Kernel\Http\RouteCollector;
use Clube\Kernel\Module\ModuleInterface;
use Clube\Kernel\Support\ItemDeMenu;
use Clube\Kernel\Support\Navegacao;
use Clube\Modules\Identidade\Presentation\AcessoController;
use Clube\Modules\Identidade\Presentation\ContaController;
use Psr\Container\ContainerInterface;

/**
 * Módulo de identidade e acesso: entrar por qualquer meio ligado, sair, confirmar a
 * identidade e cuidar da própria conta. Os contratos, a sessão e o RBAC vivem no
 * núcleo (ADR 0008).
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
        $menu = $container->get(Navegacao::class);
        $menu->adicionar(Navegacao::EQUIPE, new ItemDeMenu('Minha conta', '/conta', 'conta', 90));
        $menu->adicionar(Navegacao::PORTAL, new ItemDeMenu('Conta', '/conta', 'conta', 90));

        $routes->get('/entrar', [AcessoController::class, 'mostrar'], ['public' => true]);
        $routes->post('/entrar', [AcessoController::class, 'entrar'], ['public' => true]);
        $routes->get('/entrar/continuar', [AcessoController::class, 'mostrarEtapa'], ['public' => true]);
        $routes->post('/entrar/continuar', [AcessoController::class, 'continuar'], ['public' => true]);
        $routes->get('/sair', [AcessoController::class, 'sair'], ['public' => true]);

        // Área 'conta': qualquer pessoa que entrou, da equipe ou do portal, sobre si mesma.
        $routes->get('/conta', [ContaController::class, 'mostrar'], ['area' => 'conta']);
        $routes->post('/conta/senha', [ContaController::class, 'trocarSenha'], ['area' => 'conta']);
    }
}
