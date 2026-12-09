<?php

declare(strict_types=1);

namespace Clube\Modules\Pagamentos;

use Clube\Kernel\Ambiente\ConferenciaDoAmbiente;
use Clube\Kernel\Ambiente\Verificacao;
use Clube\Kernel\Config\Config;
use Clube\Kernel\Events\EventDispatcher;
use Clube\Kernel\Http\RouteCollector;
use Clube\Kernel\Module\Modulo;
use Clube\Kernel\Rbac\Papel;
use Clube\Kernel\Rbac\Permissao;
use Clube\Kernel\Support\ServicosDeTela;
use Clube\Modules\Inscricoes\Domain\InscricaoCancelada;
use Clube\Modules\Inscricoes\Domain\InscricaoConfirmada;
use Clube\Modules\Pagamentos\Domain\GatewayPagamento;
use Clube\Modules\Pagamentos\Domain\PagamentoRepository;
use Clube\Modules\Pagamentos\Infrastructure\GatewayFactory;
use Clube\Modules\Pagamentos\Infrastructure\GatewaySimulado;
use Clube\Modules\Pagamentos\Infrastructure\SqlPagamentoRepository;
use Clube\Modules\Pagamentos\Presentation\ConsultaPagamentos;
use Clube\Modules\Pagamentos\Presentation\PagamentoController;
use Clube\Modules\Pagamentos\Presentation\PagamentoGestaoController;
use Clube\Modules\Pagamentos\Presentation\PagamentoSimuladoController;
use Psr\Container\ContainerInterface;

/**
 * Módulo Pagamentos (Fase 2): pagamento online da taxa de evento.
 *
 * Depende de Inscrições; Inscrições não conhece este módulo. As telas só mostram
 * o botão "Pagar" porque este módulo oferece o serviço de tela 'pagamentos':
 * desligado, tudo o mais segue funcionando e a inscrição permanece pendente.
 */
final class PagamentosModule extends Modulo
{
    public function register(
        RouteCollector $routes,
        EventDispatcher $events,
        ContainerInterface $container,
    ): void {
        /** @var GatewayPagamento $gateway */
        $gateway = $container->get(GatewayPagamento::class);
        $container->get(ConferenciaDoAmbiente::class)->registrar(static fn (): array => [match (true) {
            $container->get(Config::class)->get('pagamentos.provedor') === GatewaySimulado::PROVEDOR => Verificacao::erro('PAGAMENTO_PROVEDOR está "simulado": ninguém paga de verdade. Use "nenhum" até haver um provedor.'),
            $gateway->disponivel() => Verificacao::certo('O pagamento online está ligado.'),
            default => Verificacao::atencao('Sem pagamento online: a taxa dos eventos é acertada na secretaria.'),
        }]);
        $container->get(ServicosDeTela::class)->oferecer(
            'pagamentos',
            static fn (): ConsultaPagamentos => $container->get(ConsultaPagamentos::class),
        );

        $routes->post('/portal/inscricoes/{id:\d+}/pagar', [PagamentoController::class, 'pagarNoPortal'], [
            'area' => 'portal',
            'auditoria' => ['Pagamento', 'Pediu para pagar a taxa de uma inscrição.', 'Inscrição'],
        ]);
        $routes->post('/inscricao/{codigo:ins_[a-f0-9]+}/pagar', [PagamentoController::class, 'pagarComoConvidado'], [
            'public' => true,
            'endereco_secreto' => true,
            'auditoria' => ['Pagamento', 'Pediu para pagar a taxa de uma inscrição de convidado.'],
        ]);
        $routes->post('/pagamentos/aviso', [PagamentoController::class, 'receberAviso'], [
            'public' => true, 'origem_externa' => true,
            'auditoria' => ['Aviso do provedor', 'Enviou um aviso de pagamento ao sistema.'],
        ]);
        $routes->get('/gestao/eventos/{id:\d+}/pagamentos', [PagamentoGestaoController::class, 'doEvento'], [
            'permission' => 'pagamentos.ver',
            'auditoria' => ['Consulta de dados pessoais', 'Consultou os pagamentos de um evento.', 'Evento'],
        ]);

        // Página do provedor de mentira: só existe em desenvolvimento.
        if ($gateway instanceof GatewaySimulado) {
            $routes->get('/pagamento-simulado/{referencia:pag_[a-f0-9]+}', [PagamentoSimuladoController::class, 'abrir'], [
                'public' => true,
                'auditoria' => ['Pagamento', 'Abriu a página de pagamento de teste.'],
            ]);
            $routes->post('/pagamento-simulado/{referencia:pag_[a-f0-9]+}', [PagamentoSimuladoController::class, 'concluir'], [
                'public' => true,
                'auditoria' => ['Pagamento', 'Escolheu o resultado de um pagamento de teste.'],
            ]);
        }

        // Cancelada, ou confirmada na secretaria, a inscrição não continua com cobrança em aberto.
        $encerrar = static function (InscricaoCancelada|InscricaoConfirmada $evento) use ($container): void {
            $container->get(PagamentoRepository::class)->cancelarEmAberto($evento->inscricaoId);
        };
        $events->listen(InscricaoCancelada::class, $encerrar);
        $events->listen(InscricaoConfirmada::class, $encerrar);
    }

    public function ligacoes(): array
    {
        return [
            PagamentoRepository::class => SqlPagamentoRepository::class,
            // O provedor escolhido em config/pagamentos.php.
            GatewayPagamento::class => static fn (GatewayFactory $fabrica): GatewayPagamento => $fabrica->criar(),
        ];
    }

    public function permissoes(): array
    {
        return [
            new Permissao('pagamentos.ver', 'Ver pagamentos de eventos', [Papel::Secretaria]),
        ];
    }
}
