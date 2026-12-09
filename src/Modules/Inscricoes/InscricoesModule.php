<?php

declare(strict_types=1);

namespace Clube\Modules\Inscricoes;

use Clube\Kernel\Events\EventDispatcher;
use Clube\Kernel\Http\RouteCollector;
use Clube\Kernel\Module\Modulo;
use Clube\Kernel\Rbac\Papel;
use Clube\Kernel\Rbac\Permissao;
use Clube\Kernel\Support\AvisosInternos;
use Clube\Kernel\Support\DadosPessoais;
use Clube\Kernel\Support\DestaquesDoPortal;
use Clube\Kernel\Support\ItemDeMenu;
use Clube\Kernel\Support\Navegacao;
use Clube\Kernel\Support\ServicosDeTela;
use Clube\Modules\Inscricoes\Domain\InscricaoRepository;
use Clube\Modules\Inscricoes\Domain\InscricoesBarradas;
use Clube\Modules\Inscricoes\Infrastructure\SqlInscricaoRepository;
use Clube\Modules\Inscricoes\Infrastructure\SqlInscricoesBarradas;
use Clube\Modules\Inscricoes\Presentation\AgendaDoAssociado;
use Clube\Modules\Inscricoes\Presentation\AvisoDeInscricoesBarradas;
use Clube\Modules\Inscricoes\Presentation\ConsultaInscricoes;
use Clube\Modules\Inscricoes\Presentation\ConviteController;
use Clube\Modules\Inscricoes\Presentation\InscricaoGestaoController;
use Clube\Modules\Inscricoes\Presentation\PortalInscricaoController;
use Psr\Container\ContainerInterface;

/**
 * Módulo Inscrições (Fase 2): o associado logado se inscreve em eventos pelo
 * portal (escopo por dono), o convidado por um link, e a equipe cuida dos inscritos.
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

        $container->get(ServicosDeTela::class)->oferecer(
            'inscricoes',
            static fn (): ConsultaInscricoes => $container->get(ConsultaInscricoes::class),
        );

        $container->get(DadosPessoais::class)->registrar(
            'inscricoes',
            static fn (int $associadoId): array => $container->get(ConsultaInscricoes::class)->paraCopia($associadoId),
        );

        $container->get(DestaquesDoPortal::class)->registrar(
            static fn (int $associadoId): array => $container->get(AgendaDoAssociado::class)->destaques($associadoId)
        );

        $menu = $container->get(Navegacao::class);
        // As inscrições ficam dentro de Eventos: na barra do portal cabem 4 destinos (ADR 0014).
        $menu->adicionar(Navegacao::PORTAL, new ItemDeMenu('Eventos', '/portal/eventos', 'eventos', 20, tambem: ['/portal/inscricoes']));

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

        // Equipe: inscritos de um evento e o que se faz com cada um.
        $routes->get('/gestao/eventos/{id:\d+}/inscricoes', [InscricaoGestaoController::class, 'doEvento'], [
            'permission' => 'inscricoes.ver',
            'auditoria' => ['Consulta de dados pessoais', 'Consultou os inscritos de um evento.', 'Evento'],
        ]);
        $routes->get('/gestao/eventos/{id:\d+}/inscricoes/planilha', [InscricaoGestaoController::class, 'planilha'], [
            'permission' => 'inscricoes.ver',
            'auditoria' => ['Exportação', 'Baixou a planilha de inscritos de um evento.', 'Evento'],
        ]);
        $routes->get('/gestao/eventos/{id:\d+}/inscrever', [InscricaoGestaoController::class, 'escolherAssociado'], [
            'permission' => 'inscricoes.editar',
            'auditoria' => ['Consulta de dados pessoais', 'Procurou um associado para inscrever em um evento.', 'Evento'],
        ]);
        $routes->post('/gestao/eventos/{id:\d+}/inscrever', [InscricaoGestaoController::class, 'inscrever'], [
            'permission' => 'inscricoes.editar',
            'auditoria' => ['Inscrição', 'Pediu para inscrever um associado em um evento.', 'Evento'],
        ]);
        $routes->get('/gestao/eventos/inscricao/{id:\d+}', [InscricaoGestaoController::class, 'ver'], [
            'permission' => 'inscricoes.ver',
            'auditoria' => ['Consulta de dados pessoais', 'Consultou uma inscrição.', 'Inscrição'],
        ]);
        $routes->get('/gestao/eventos/inscricao/{id:\d+}/confirmar', [InscricaoGestaoController::class, 'pedirConfirmacao'], [
            'permission' => 'inscricoes.editar',
            'auditoria' => ['Confirmação', 'Abriu a confirmação de uma inscrição.', 'Inscrição'],
        ]);
        $routes->post('/gestao/eventos/inscricao/{id:\d+}/confirmar', [InscricaoGestaoController::class, 'confirmar'], [
            'permission' => 'inscricoes.editar',
            'auditoria' => ['Confirmação', 'Pediu para confirmar uma inscrição.', 'Inscrição'],
        ]);
        $routes->post('/gestao/eventos/inscricao/{id:\d+}/chamar', [InscricaoGestaoController::class, 'chamar'], [
            'permission' => 'inscricoes.editar',
            'auditoria' => ['Lista de espera', 'Pediu para chamar alguém da lista de espera.', 'Inscrição'],
        ]);
        $routes->get('/gestao/eventos/inscricao/{id:\d+}/cancelar', [InscricaoGestaoController::class, 'pedirCancelamento'], [
            'permission' => 'inscricoes.editar',
            'auditoria' => ['Cancelamento', 'Abriu o cancelamento de uma inscrição.', 'Inscrição'],
        ]);
        $routes->post('/gestao/eventos/inscricao/{id:\d+}/cancelar', [InscricaoGestaoController::class, 'cancelar'], [
            'permission' => 'inscricoes.editar',
            'auditoria' => ['Cancelamento', 'Pediu para cancelar a inscrição de alguém.', 'Inscrição'],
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
            new Permissao('inscricoes.editar', 'Inscrever associados, confirmar, chamar da espera e cancelar inscrições', [Papel::Secretaria]),
        ];
    }
}
