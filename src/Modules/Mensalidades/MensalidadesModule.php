<?php

declare(strict_types=1);

namespace Clube\Modules\Mensalidades;

use Clube\Kernel\Events\EventDispatcher;
use Clube\Kernel\Http\RouteCollector;
use Clube\Kernel\Module\Modulo;
use Clube\Kernel\Rbac\Papel;
use Clube\Kernel\Rbac\Permissao;
use Clube\Kernel\Support\DadosPessoais;
use Clube\Kernel\Support\DestaquesDoPortal;
use Clube\Kernel\Support\ServicosDeTela;
use Clube\Kernel\Tarefas\RegistroDeTarefas;
use Clube\Modules\Associados\Domain\AssociadoExcluido;
use Clube\Modules\Mensalidades\Application\AtualizarMensalidades;
use Clube\Modules\Mensalidades\Domain\FonteDeMensalidades;
use Clube\Modules\Mensalidades\Domain\MensalidadesRepository;
use Clube\Modules\Mensalidades\Infrastructure\MensalidadesDeDemonstracao;
use Clube\Modules\Mensalidades\Infrastructure\SqlMensalidadesRepository;
use Clube\Modules\Mensalidades\Presentation\ConsultaMensalidades;
use Clube\Modules\Mensalidades\Presentation\MensalidadesController;
use Psr\Container\ContainerInterface;

/**
 * Mostra a situação das mensalidades, que é do sistema financeiro do clube. Este módulo só
 * pergunta e guarda uma cópia com a hora; quem responde é outro módulo (hoje, Legado).
 */
final class MensalidadesModule extends Modulo
{
    private const int MINUTOS = 60;

    public function register(
        RouteCollector $routes,
        EventDispatcher $events,
        ContainerInterface $container,
    ): void {
        $events->listen(AssociadoExcluido::class, static function (AssociadoExcluido $e) use ($container): void {
            $container->get(MensalidadesRepository::class)->esquecer($e->associadoId);
        });

        // Sem uma fonte configurada, não há o que mostrar.
        if (!$container->get(FonteDeMensalidades::class)->ligada()) {
            return;
        }

        $container->get(RegistroDeTarefas::class)->registrar(AtualizarMensalidades::NOME, AtualizarMensalidades::class, cadaMinutos: self::MINUTOS);
        $container->get(ServicosDeTela::class)->oferecer(
            'mensalidades',
            static fn (): ConsultaMensalidades => $container->get(ConsultaMensalidades::class),
        );
        $container->get(DadosPessoais::class)->registrar(
            'mensalidades',
            static fn (int $associadoId): ?array => $container->get(ConsultaMensalidades::class)->paraCopia($associadoId),
        );
        $container->get(DestaquesDoPortal::class)->registrar(
            static fn (int $associadoId): array => $container->get(ConsultaMensalidades::class)->destaques($associadoId)
        );

        $routes->get('/portal/mensalidades', [MensalidadesController::class, 'minhas'], [
            'area' => 'portal',
            'auditoria' => ['Consulta', 'Consultou a situação das próprias mensalidades.'],
        ]);
        $routes->post('/gestao/associados/{id:\d+}/mensalidades', [MensalidadesController::class, 'conferirAgora'], [
            'permission' => 'mensalidades.ver',
            'auditoria' => ['Consulta de dados pessoais', 'Conferiu as mensalidades de um associado no sistema financeiro.', 'Associado'],
        ]);
    }

    public function ligacoes(): array
    {
        return [MensalidadesRepository::class => SqlMensalidadesRepository::class];
    }

    public function permissoes(): array
    {
        return [
            new Permissao('mensalidades.ver', 'Ver se as mensalidades de um associado estão em dia', [Papel::Secretaria]),
        ];
    }

    public function demonstracao(): string
    {
        return MensalidadesDeDemonstracao::class;
    }
}
