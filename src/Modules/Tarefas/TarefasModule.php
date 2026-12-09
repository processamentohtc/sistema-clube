<?php

declare(strict_types=1);

namespace Clube\Modules\Tarefas;

use Clube\Kernel\Events\EventDispatcher;
use Clube\Kernel\Http\RouteCollector;
use Clube\Kernel\Module\Modulo;
use Clube\Kernel\Rbac\Papel;
use Clube\Kernel\Rbac\Permissao;
use Clube\Kernel\Support\AvisosInternos;
use Clube\Kernel\Support\ItemDeMenu;
use Clube\Kernel\Support\Navegacao;
use Clube\Modules\Tarefas\Presentation\AvisoDeTarefas;
use Clube\Modules\Tarefas\Presentation\TarefaController;
use Psr\Container\ContainerInterface;

/**
 * O que o sistema faz sozinho e, às vezes, não consegue. A fila é do núcleo (Kernel\Tarefas);
 * este módulo só a mostra a quem pode resolver.
 */
final class TarefasModule extends Modulo
{
    public function register(
        RouteCollector $routes,
        EventDispatcher $events,
        ContainerInterface $container,
    ): void {
        $container->get(Navegacao::class)
            ->adicionar(Navegacao::EQUIPE, new ItemDeMenu('Tarefas automáticas', '/gestao/tarefas', 'configuracoes', 85, 'tarefas.resolver'));
        $container->get(AvisosInternos::class)->registrar(static fn (): array => $container->get(AvisoDeTarefas::class)->avisos());

        $routes->get('/gestao/tarefas', [TarefaController::class, 'index'], [
            'permission' => 'tarefas.resolver',
            'auditoria' => ['Consulta', 'Consultou as tarefas automáticas.'],
        ]);
        $routes->post('/gestao/tarefas/{id:\d+}/repetir', [TarefaController::class, 'repetir'], [
            'permission' => 'tarefas.resolver',
            'auditoria' => ['Tarefa automática', 'Pediu para repetir uma tarefa parada.', 'Tarefa'],
        ]);
        $routes->get('/gestao/tarefas/{id:\d+}/descartar', [TarefaController::class, 'pedirDescarte'], [
            'permission' => 'tarefas.resolver',
            'auditoria' => ['Tarefa automática', 'Abriu o descarte de uma tarefa parada.', 'Tarefa'],
        ]);
        $routes->post('/gestao/tarefas/{id:\d+}/descartar', [TarefaController::class, 'descartar'], [
            'permission' => 'tarefas.resolver',
            'auditoria' => ['Tarefa automática', 'Pediu para descartar uma tarefa parada.', 'Tarefa'],
        ]);
    }

    public function titulo(): string
    {
        return 'Tarefas automáticas';
    }

    public function permissoes(): array
    {
        return [
            new Permissao('tarefas.resolver', 'Ver e resolver as tarefas automáticas que pararam', [Papel::Administrador]),
        ];
    }
}
