<?php

declare(strict_types=1);

namespace Clube\Modules\Eventos;

use Clube\Kernel\Events\EventDispatcher;
use Clube\Kernel\Http\RouteCollector;
use Clube\Kernel\Module\Modulo;
use Clube\Kernel\Rbac\Papel;
use Clube\Kernel\Rbac\Permissao;
use Clube\Kernel\Support\ItemDeMenu;
use Clube\Kernel\Support\Navegacao;
use Clube\Modules\Eventos\Domain\EventoRepository;
use Clube\Modules\Eventos\Infrastructure\EventoDeDemonstracao;
use Clube\Modules\Eventos\Infrastructure\SqlEventoRepository;
use Clube\Modules\Eventos\Presentation\EventoController;
use Clube\Modules\Eventos\Presentation\EventoPublicoController;
use Psr\Container\ContainerInterface;

/**
 * Módulo Eventos (Fase 2): base de Inscrições e taxa de evento.
 *
 * - Divulgação PÚBLICA (sem login, só publicados): /eventos e /eventos/{id}.
 * - GESTÃO interna (operacional, permissões 'eventos.*'): /gestao/eventos...
 *
 * Desligar este módulo (removê-lo de config/modulos.php) não afeta o núcleo nem os
 * demais — as duas áreas somem juntas.
 */
final class EventosModule extends Modulo
{
    public function register(
        RouteCollector $routes,
        EventDispatcher $events,
        ContainerInterface $container,
    ): void {
        $menu = $container->get(Navegacao::class);
        $menu->adicionar(Navegacao::EQUIPE, new ItemDeMenu('Eventos', '/gestao/eventos', 'eventos', 20, 'eventos.ver'));

        // Divulgação pública (só leitura, sem dado pessoal).
        $routes->get('/eventos', [EventoPublicoController::class, 'index'], [
            'public' => true,
            'auditoria' => ['Acesso', 'Abriu a divulgação dos próximos eventos.'],
        ]);
        $routes->get('/eventos/{id:\d+}', [EventoPublicoController::class, 'ver'], [
            'public' => true,
            'auditoria' => ['Acesso', 'Abriu a divulgação de um evento.', 'Evento'],
        ]);

        // Gestão interna.
        $routes->get('/gestao/eventos', [EventoController::class, 'index'], [
            'permission' => 'eventos.ver',
            'auditoria' => ['Consulta', 'Consultou a lista de eventos.'],
        ]);
        $routes->get('/gestao/eventos/novo', [EventoController::class, 'novo'], [
            'permission' => 'eventos.criar',
            'auditoria' => ['Cadastro', 'Abriu o formulário de novo evento.'],
        ]);
        $routes->post('/gestao/eventos', [EventoController::class, 'salvar'], [
            'permission' => 'eventos.criar',
            'auditoria' => ['Cadastro', 'Enviou o cadastro de um evento.'],
        ]);
        $routes->get('/gestao/eventos/{id:\d+}', [EventoController::class, 'ver'], [
            'permission' => 'eventos.ver',
            'auditoria' => ['Consulta', 'Consultou um evento.', 'Evento'],
        ]);
        $routes->get('/gestao/eventos/{id:\d+}/editar', [EventoController::class, 'editar'], [
            'permission' => 'eventos.editar',
            'auditoria' => ['Edição', 'Abriu a edição de um evento.', 'Evento'],
        ]);
        $routes->post('/gestao/eventos/{id:\d+}', [EventoController::class, 'atualizar'], [
            'permission' => 'eventos.editar',
            'auditoria' => ['Edição', 'Enviou a alteração de um evento.', 'Evento'],
        ]);
        $routes->post('/gestao/eventos/{id:\d+}/publicar', [EventoController::class, 'publicar'], [
            'permission' => 'eventos.editar',
            'auditoria' => ['Edição', 'Pediu para publicar um evento.', 'Evento'],
        ]);
        $routes->get('/gestao/eventos/{id:\d+}/cancelar', [EventoController::class, 'confirmarCancelamento'], [
            'permission' => 'eventos.editar',
            'auditoria' => ['Cancelamento', 'Abriu o cancelamento de um evento.', 'Evento'],
        ]);
        $routes->post('/gestao/eventos/{id:\d+}/cancelar', [EventoController::class, 'cancelar'], [
            'permission' => 'eventos.editar',
            'auditoria' => ['Cancelamento', 'Pediu para cancelar um evento.', 'Evento'],
        ]);
        $routes->get('/gestao/eventos/{id:\d+}/excluir', [EventoController::class, 'confirmarExclusao'], [
            'permission' => 'eventos.excluir',
            'auditoria' => ['Exclusão', 'Abriu a exclusão de um evento.', 'Evento'],
        ]);
        $routes->post('/gestao/eventos/{id:\d+}/excluir', [EventoController::class, 'excluir'], [
            'permission' => 'eventos.excluir',
            'auditoria' => ['Exclusão', 'Pediu para excluir um evento.', 'Evento'],
        ]);
    }

    public function ligacoes(): array
    {
        return [
            EventoRepository::class => SqlEventoRepository::class,
        ];
    }

    public function permissoes(): array
    {
        return [
            new Permissao('eventos.ver', 'Ver eventos', [Papel::Secretaria]),
            new Permissao('eventos.criar', 'Criar eventos', [Papel::Secretaria]),
            new Permissao('eventos.editar', 'Editar eventos', [Papel::Secretaria]),
            new Permissao('eventos.excluir', 'Excluir eventos', [Papel::Secretaria]),
        ];
    }

    public function demonstracao(): string
    {
        return EventoDeDemonstracao::class;
    }
}
