<?php

declare(strict_types=1);

namespace Clube\Modules\Inscricoes;

use Clube\Kernel\Events\EventDispatcher;
use Clube\Kernel\Http\RouteCollector;
use Clube\Kernel\Module\Modulo;
use Clube\Kernel\Rbac\Papel;
use Clube\Kernel\Rbac\Permissao;
use Clube\Kernel\Support\AvisosInternos;
use Clube\Kernel\Support\DestaquesDoPortal;
use Clube\Kernel\Support\ItemDeMenu;
use Clube\Kernel\Support\Navegacao;
use Clube\Modules\Inscricoes\Domain\InscricaoRepository;
use Clube\Modules\Inscricoes\Domain\InscricoesBarradas;
use Clube\Modules\Inscricoes\Infrastructure\SqlInscricaoRepository;
use Clube\Modules\Inscricoes\Infrastructure\SqlInscricoesBarradas;
use Clube\Modules\Inscricoes\Presentation\AgendaDoAssociado;
use Clube\Modules\Inscricoes\Presentation\AvisoDeInscricoesBarradas;
use Clube\Modules\Inscricoes\Presentation\ConviteController;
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
final class InscricoesModule extends Modulo
{
    public function register(
        RouteCollector $routes,
        EventDispatcher $events,
        ContainerInterface $container,
    ): void {
        $container->get(AvisosInternos::class)->registrar(
            static fn (): array => $container->get(AvisoDeInscricoesBarradas::class)->avisos()
        );

        $container->get(DestaquesDoPortal::class)->registrar(
            static fn (int $associadoId): array => $container->get(AgendaDoAssociado::class)->destaques($associadoId)
        );

        $menu = $container->get(Navegacao::class);
        $menu->adicionar(Navegacao::PORTAL, new ItemDeMenu('Eventos', '/portal/eventos', 'eventos', 20));
        $menu->adicionar(Navegacao::PORTAL, new ItemDeMenu('Inscrições', '/portal/inscricoes', 'inscricoes', 30));

        // Portal do associado (área externa, escopo por dono).
        $routes->get('/portal/eventos', [PortalInscricaoController::class, 'eventos'], [
            'area' => 'portal',
            'auditoria' => ['Acesso', 'Abriu os próximos eventos no portal.'],
        ]);
        $routes->get('/portal/eventos/{id:\d+}', [PortalInscricaoController::class, 'evento'], [
            'area' => 'portal',
            'auditoria' => ['Acesso', 'Abriu um evento no portal.', 'Evento'],
        ]);
        $routes->post('/portal/eventos/{id:\d+}/inscrever', [PortalInscricaoController::class, 'inscrever'], [
            'area' => 'portal',
            'auditoria' => ['Inscrição', 'Pediu para se inscrever em um evento.', 'Evento'],
        ]);
        $routes->get('/portal/inscricoes', [PortalInscricaoController::class, 'minhas'], [
            'area' => 'portal',
            'auditoria' => ['Consulta', 'Consultou as próprias inscrições.'],
        ]);
        $routes->get('/portal/inscricoes/{id:\d+}', [PortalInscricaoController::class, 'inscricao'], [
            'area' => 'portal',
            'auditoria' => ['Consulta', 'Consultou uma inscrição própria.', 'Inscrição'],
        ]);
        $routes->post('/portal/inscricoes/{id:\d+}/cancelar', [PortalInscricaoController::class, 'cancelarInscricao'], [
            'area' => 'portal',
            'auditoria' => ['Cancelamento', 'Pediu para cancelar uma inscrição própria.', 'Inscrição'],
        ]);

        // Gestão interna: inscritos de um evento + gerar link de convite.
        $routes->get('/gestao/eventos/{id:\d+}/inscricoes', [InscricaoGestaoController::class, 'doEvento'], [
            'permission' => 'inscricoes.ver',
            'auditoria' => ['Consulta de dados pessoais', 'Consultou os inscritos de um evento.', 'Evento'],
        ]);
        $routes->post('/gestao/eventos/{id:\d+}/convite', [InscricaoGestaoController::class, 'gerarConvite'], [
            'permission' => 'eventos.editar',
            'auditoria' => ['Convite', 'Gerou o link de convite de um evento.', 'Evento'],
        ]);

        // Página PÚBLICA por token: inscrição de convidado (sem conta).
        $routes->get('/convite/{token:[A-Za-z0-9_]+}', [ConviteController::class, 'abrir'], [
            'public' => true,
            'endereco_secreto' => true,
            'auditoria' => ['Acesso', 'Abriu a página de inscrição de convidado.'],
        ]);
        $routes->post('/convite/{token:[A-Za-z0-9_]+}', [ConviteController::class, 'inscrever'], [
            'public' => true,
            'endereco_secreto' => true,
            'auditoria' => ['Inscrição', 'Enviou uma inscrição de convidado.'],
        ]);
        $routes->get('/inscricao/{codigo:ins_[a-f0-9]+}', [ConviteController::class, 'comprovante'], [
            'public' => true,
            'endereco_secreto' => true,
            'auditoria' => ['Consulta de dados pessoais', 'Consultou o comprovante de uma inscrição de convidado.'],
        ]);
    }

    public function titulo(): string
    {
        return 'Inscrições';
    }

    public function ligacoes(): array
    {
        return [
            InscricaoRepository::class => SqlInscricaoRepository::class,
            InscricoesBarradas::class => SqlInscricoesBarradas::class,
        ];
    }

    public function permissoes(): array
    {
        return [
            new Permissao('inscricoes.ver', 'Ver inscrições em eventos', [Papel::Secretaria]),
        ];
    }
}
