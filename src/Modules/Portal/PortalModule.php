<?php

declare(strict_types=1);

namespace Clube\Modules\Portal;

use Clube\Kernel\Events\EventDispatcher;
use Clube\Kernel\Http\RouteCollector;
use Clube\Kernel\Module\Modulo;
use Clube\Kernel\Support\ItemDeMenu;
use Clube\Kernel\Support\Navegacao;
use Clube\Modules\Portal\Presentation\PortalController;
use Psr\Container\ContainerInterface;

/**
 * Portal do associado: área EXTERNA autenticada, isolada da área interna.
 * Rotas declaram area 'portal' — só usuários vinculados a um associado entram,
 * e cada um vê apenas os próprios dados (escopo por dono). Ver doc 10.
 */
final class PortalModule extends Modulo
{
    public function register(
        RouteCollector $routes,
        EventDispatcher $events,
        ContainerInterface $container,
    ): void {
        $menu = $container->get(Navegacao::class);
        $menu->adicionar(Navegacao::PORTAL, new ItemDeMenu('Início', '/portal', 'inicio', 10));

        $routes->get('/portal', [PortalController::class, 'painel'], [
            'area' => 'portal',
            'auditoria' => ['Acesso', 'Abriu o início do portal.'],
        ]);
        $routes->get('/portal/meus-dados', [PortalController::class, 'meusDados'], [
            'area' => 'portal',
            'auditoria' => ['Consulta de dados pessoais', 'Consultou o próprio cadastro.'],
        ]);
        $routes->get('/portal/meus-dados.json', [PortalController::class, 'exportar'], [
            'area' => 'portal',
            'auditoria' => ['Exportação de dados pessoais', 'Baixou uma cópia dos próprios dados.'],
        ]);
    }
}
