<?php

declare(strict_types=1);

namespace Clube\Modules\Reservas;

use Clube\Kernel\Events\EventDispatcher;
use Clube\Kernel\Http\RouteCollector;
use Clube\Kernel\Module\Modulo;
use Clube\Kernel\Rbac\Papel;
use Clube\Kernel\Rbac\Permissao;
use Clube\Kernel\Support\DadosPessoais;
use Clube\Kernel\Support\DestaquesDoPortal;
use Clube\Kernel\Support\ItemDeMenu;
use Clube\Kernel\Support\Navegacao;
use Clube\Modules\Quadras\Domain\QuadraExcluida;
use Clube\Modules\Reservas\Application\CancelarReservasDaQuadra;
use Clube\Modules\Reservas\Domain\RegrasDeReservaRepository;
use Clube\Modules\Reservas\Domain\ReservaRepository;
use Clube\Modules\Reservas\Infrastructure\ReservaDeDemonstracao;
use Clube\Modules\Reservas\Infrastructure\SqlRegrasDeReservaRepository;
use Clube\Modules\Reservas\Infrastructure\SqlReservaRepository;
use Clube\Modules\Reservas\Presentation\PortalReservaController;
use Clube\Modules\Reservas\Presentation\ReservaGestaoController;
use Clube\Modules\Reservas\Presentation\ReservasDoAssociado;
use Psr\Container\ContainerInterface;

/**
 * Reservas de quadra (Fase 3): o associado reserva pelo portal; a equipe vê a agenda do dia,
 * reserva por quem ligou, bloqueia horários e ajusta as regras.
 *
 * Usa as quadras do módulo Quadras e os associados do módulo Associados, só pelo Domain deles.
 */
final class ReservasModule extends Modulo
{
    public function register(
        RouteCollector $routes,
        EventDispatcher $events,
        ContainerInterface $container,
    ): void {
        $events->listen(QuadraExcluida::class, static function (QuadraExcluida $fato) use ($container): void {
            $container->get(CancelarReservasDaQuadra::class)($fato);
        });

        $container->get(DestaquesDoPortal::class)->registrar(
            static fn (int $associadoId): array => $container->get(ReservasDoAssociado::class)->destaques($associadoId)
        );
        $container->get(DadosPessoais::class)->registrar(
            'reservas',
            static fn (int $associadoId): array => $container->get(ReservasDoAssociado::class)->paraCopia($associadoId),
        );

        $menu = $container->get(Navegacao::class);
        $menu->adicionar(Navegacao::PORTAL, new ItemDeMenu('Reservas', '/portal/reservas', 'reservas', 15));
        $menu->adicionar(Navegacao::EQUIPE, new ItemDeMenu('Reservas', '/gestao/reservas', 'reservas', 15, 'reservas.ver'));

        // Portal do associado (escopo por dono).
        $routes->get('/portal/reservas', [PortalReservaController::class, 'minhas'], [
            'area' => 'portal',
            'auditoria' => ['Consulta', 'Consultou as próprias reservas de quadra.'],
        ]);
        $routes->get('/portal/reservas/horarios', [PortalReservaController::class, 'horarios'], [
            'area' => 'portal',
            'auditoria' => ['Acesso', 'Consultou os horários livres das quadras.'],
        ]);
        $routes->get('/portal/reservas/nova', [PortalReservaController::class, 'confirmar'], [
            'area' => 'portal',
            'auditoria' => ['Acesso', 'Abriu a confirmação de uma reserva de quadra.'],
        ]);
        $routes->post('/portal/reservas', [PortalReservaController::class, 'reservar'], [
            'area' => 'portal',
            'auditoria' => ['Reserva', 'Pediu para reservar uma quadra.'],
        ]);
        $routes->get('/portal/reservas/{id:\d+}', [PortalReservaController::class, 'reserva'], [
            'area' => 'portal',
            'auditoria' => ['Consulta', 'Consultou uma reserva própria.', 'Reserva'],
        ]);
        $routes->post('/portal/reservas/{id:\d+}/cancelar', [PortalReservaController::class, 'cancelarReserva'], [
            'area' => 'portal',
            'auditoria' => ['Cancelamento', 'Pediu para cancelar uma reserva própria.', 'Reserva'],
        ]);

        // Equipe.
        $routes->get('/gestao/reservas', [ReservaGestaoController::class, 'agenda'], [
            'permission' => 'reservas.ver',
            'auditoria' => ['Consulta de dados pessoais', 'Consultou a agenda das quadras.'],
        ]);
        $routes->get('/gestao/reservas/nova', [ReservaGestaoController::class, 'escolherAssociado'], [
            'permission' => 'reservas.editar',
            'auditoria' => ['Consulta de dados pessoais', 'Procurou um associado para reservar uma quadra.'],
        ]);
        $routes->post('/gestao/reservas', [ReservaGestaoController::class, 'reservarPara'], [
            'permission' => 'reservas.editar',
            'auditoria' => ['Reserva', 'Pediu para reservar uma quadra para um associado.'],
        ]);
        $routes->get('/gestao/reservas/bloquear', [ReservaGestaoController::class, 'formularioDeBloqueio'], [
            'permission' => 'reservas.editar',
            'auditoria' => ['Bloqueio', 'Abriu o bloqueio de horário de uma quadra.'],
        ]);
        $routes->post('/gestao/reservas/bloquear', [ReservaGestaoController::class, 'bloquearHorario'], [
            'permission' => 'reservas.editar',
            'auditoria' => ['Bloqueio', 'Pediu para bloquear um horário de uma quadra.'],
        ]);
        $routes->get('/gestao/reservas/regras', [ReservaGestaoController::class, 'formularioDeRegras'], [
            'permission' => 'reservas.regras',
            'auditoria' => ['Configuração', 'Abriu as regras das reservas.'],
        ]);
        $routes->post('/gestao/reservas/regras', [ReservaGestaoController::class, 'salvarRegras'], [
            'permission' => 'reservas.regras',
            'auditoria' => ['Configuração', 'Pediu para mudar as regras das reservas.'],
        ]);
        $routes->get('/gestao/reservas/{id:\d+}', [ReservaGestaoController::class, 'ver'], [
            'permission' => 'reservas.ver',
            'auditoria' => ['Consulta de dados pessoais', 'Consultou uma reserva de quadra.', 'Reserva'],
        ]);
        $routes->get('/gestao/reservas/{id:\d+}/cancelar', [ReservaGestaoController::class, 'pedirCancelamento'], [
            'permission' => 'reservas.editar',
            'auditoria' => ['Cancelamento', 'Abriu o cancelamento de uma reserva de quadra.', 'Reserva'],
        ]);
        $routes->post('/gestao/reservas/{id:\d+}/cancelar', [ReservaGestaoController::class, 'cancelarReserva'], [
            'permission' => 'reservas.editar',
            'auditoria' => ['Cancelamento', 'Pediu para cancelar uma reserva de quadra.', 'Reserva'],
        ]);
    }

    public function titulo(): string
    {
        return 'Reservas de quadra';
    }

    public function ligacoes(): array
    {
        return [
            ReservaRepository::class => SqlReservaRepository::class,
            RegrasDeReservaRepository::class => SqlRegrasDeReservaRepository::class,
        ];
    }

    public function permissoes(): array
    {
        return [
            new Permissao('reservas.ver', 'Ver a agenda das quadras', [Papel::Secretaria]),
            new Permissao('reservas.editar', 'Reservar por associados, bloquear horários e cancelar reservas', [Papel::Secretaria]),
            new Permissao('reservas.regras', 'Mudar as regras das reservas'),
        ];
    }

    public function demonstracao(): string
    {
        return ReservaDeDemonstracao::class;
    }
}
