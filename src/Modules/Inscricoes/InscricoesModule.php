<?php

declare(strict_types=1);

namespace Clube\Modules\Inscricoes;

use Clube\Kernel\Events\EventDispatcher;
use Clube\Kernel\Http\RouteCollector;
use Clube\Kernel\Module\ModuleInterface;
use Clube\Modules\Inscricoes\Presentation\InscricaoGestaoController;
use Clube\Modules\Inscricoes\Presentation\PortalInscricaoController;
use Psr\Container\ContainerInterface;

/**
 * Módulo Inscrições (Fase 2): o associado logado se inscreve em eventos pelo
 * portal (escopo por dono) e a gestão vê os inscritos de cada evento.
 *
 * Depende dos contratos de domínio de Eventos e Associados (via container) —
 * não reimplementa nada. Desligá-lo não afeta o núcleo nem Eventos.
 */
final class InscricoesModule implements ModuleInterface
{
    public function name(): string
    {
        return 'Inscricoes';
    }

    public function register(
        RouteCollector $routes,
        EventDispatcher $events,
        ContainerInterface $container,
    ): void {
        // Portal do associado (área externa, escopo por dono).
        $routes->get('/portal/eventos', [PortalInscricaoController::class, 'eventos'], ['area' => 'portal']);
        $routes->post('/portal/eventos/{id:\d+}/inscrever', [PortalInscricaoController::class, 'inscrever'], ['area' => 'portal']);
        $routes->get('/portal/inscricoes', [PortalInscricaoController::class, 'minhas'], ['area' => 'portal']);
        $routes->post('/portal/inscricoes/{id:\d+}/cancelar', [PortalInscricaoController::class, 'cancelarInscricao'], ['area' => 'portal']);

        // Gestão interna: inscritos de um evento.
        $routes->get('/gestao/eventos/{id:\d+}/inscricoes', [InscricaoGestaoController::class, 'doEvento'], ['permission' => 'inscricoes.ver']);
    }
}
