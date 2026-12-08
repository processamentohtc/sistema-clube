<?php

declare(strict_types=1);

namespace Clube\Modules\Auditoria;

use Clube\Kernel\Events\EventDispatcher;
use Clube\Kernel\Http\RouteCollector;
use Clube\Kernel\Module\Modulo;
use Clube\Kernel\Rbac\Papel;
use Clube\Kernel\Rbac\Permissao;
use Clube\Kernel\Support\ItemDeMenu;
use Clube\Kernel\Support\Navegacao;
use Clube\Modules\Auditoria\Presentation\AuditoriaController;
use Psr\Container\ContainerInterface;

/**
 * Módulo Auditoria: consulta (somente leitura) da trilha gravada no banco
 * separado. A gravação é do núcleo (obrigatória/automática); este módulo só
 * apresenta. Rota interna, com permissão sensível 'auditoria.ver'.
 */
final class AuditoriaModule extends Modulo
{
    public function register(
        RouteCollector $routes,
        EventDispatcher $events,
        ContainerInterface $container,
    ): void {
        $menu = $container->get(Navegacao::class);
        $menu->adicionar(Navegacao::EQUIPE, new ItemDeMenu('Auditoria', '/auditoria', 'auditoria', 80, 'auditoria.ver'));

        $routes->get('/auditoria', [AuditoriaController::class, 'index'], [
            'permission' => 'auditoria.ver',
            'auditoria' => ['Consulta de dados pessoais', 'Consultou a trilha de auditoria.'],
        ]);
        $routes->get('/auditoria/{id:\d+}', [AuditoriaController::class, 'ver'], [
            'permission' => 'auditoria.ver',
            'auditoria' => ['Consulta de dados pessoais', 'Abriu um registro da auditoria.', 'Registro da auditoria'],
        ]);
        $routes->get('/auditoria/planilha', [AuditoriaController::class, 'planilha'], [
            'permission' => 'auditoria.ver',
            'auditoria' => ['Exportação', 'Baixou a planilha da auditoria.'],
        ]);
        $routes->get('/auditoria/relatorio', [AuditoriaController::class, 'relatorio'], [
            'permission' => 'auditoria.ver',
            'auditoria' => ['Exportação', 'Abriu o relatório da auditoria para imprimir.'],
        ]);
    }

    /**
     * Sensível: fica só com o Administrador, não com a Secretaria.
     */
    public function permissoes(): array
    {
        return [
            new Permissao('auditoria.ver', 'Consultar a trilha de auditoria', [Papel::Administrador]),
        ];
    }
}
