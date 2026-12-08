<?php

declare(strict_types=1);

namespace Clube\Modules\Pagamentos;

use Clube\Kernel\Events\EventDispatcher;
use Clube\Kernel\Http\RouteCollector;
use Clube\Kernel\Module\ModuleInterface;
use Clube\Modules\Inscricoes\Domain\InscricaoCancelada;
use Clube\Modules\Pagamentos\Domain\GatewayPagamento;
use Clube\Modules\Pagamentos\Domain\PagamentoRepository;
use Clube\Modules\Pagamentos\Infrastructure\GatewaySimulado;
use Clube\Modules\Pagamentos\Presentation\ConsultaPagamentos;
use Clube\Modules\Pagamentos\Presentation\PagamentoController;
use Clube\Modules\Pagamentos\Presentation\PagamentoGestaoController;
use Clube\Modules\Pagamentos\Presentation\PagamentoSimuladoController;
use Psr\Container\ContainerInterface;
use Twig\Environment;

/**
 * Módulo Pagamentos (Fase 2): pagamento online da taxa de evento.
 *
 * Depende de Inscrições; Inscrições não conhece este módulo. As telas só mostram
 * o botão "Pagar" porque este módulo preenche a global `pagamentos` do Twig —
 * desligado, tudo o mais segue funcionando e a inscrição permanece pendente.
 */
final class PagamentosModule implements ModuleInterface
{
    public function name(): string
    {
        return 'Pagamentos';
    }

    public function register(
        RouteCollector $routes,
        EventDispatcher $events,
        ContainerInterface $container,
    ): void {
        /** @var GatewayPagamento $gateway */
        $gateway = $container->get(GatewayPagamento::class);
        /** @var Environment $twig */
        $twig = $container->get(Environment::class);
        $twig->addGlobal('pagamentos', $container->get(ConsultaPagamentos::class));

        $routes->post('/portal/inscricoes/{id:\d+}/pagar', [PagamentoController::class, 'pagarNoPortal'], ['area' => 'portal']);
        $routes->post('/inscricao/{codigo:ins_[a-f0-9]+}/pagar', [PagamentoController::class, 'pagarComoConvidado'], ['public' => true]);
        $routes->post('/pagamentos/aviso', [PagamentoController::class, 'receberAviso'], ['public' => true, 'origem_externa' => true]);
        $routes->get('/gestao/eventos/{id:\d+}/pagamentos', [PagamentoGestaoController::class, 'doEvento'], ['permission' => 'pagamentos.ver']);

        // Página do provedor de mentira: só existe em desenvolvimento.
        if ($gateway instanceof GatewaySimulado) {
            $routes->get('/pagamento-simulado/{referencia:pag_[a-f0-9]+}', [PagamentoSimuladoController::class, 'abrir'], ['public' => true]);
            $routes->post('/pagamento-simulado/{referencia:pag_[a-f0-9]+}', [PagamentoSimuladoController::class, 'concluir'], ['public' => true]);
        }

        // Inscrição cancelada não deve continuar com cobrança em aberto.
        $events->listen(
            InscricaoCancelada::class,
            static function (InscricaoCancelada $evento) use ($container): void {
                $container->get(PagamentoRepository::class)->cancelarEmAberto($evento->inscricaoId);
            },
        );
    }
}
