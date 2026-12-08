<?php

declare(strict_types=1);

namespace Clube\Modules\Pagamentos\Application;

use Clube\Kernel\Database\Transacao;
use Clube\Kernel\Events\EventDispatcher;
use Clube\Modules\Eventos\Domain\EventoRepository;
use Clube\Modules\Inscricoes\Domain\InscricaoConfirmada;
use Clube\Modules\Inscricoes\Domain\InscricaoRepository;
use Clube\Modules\Pagamentos\Domain\AvisoInvalido;
use Clube\Modules\Pagamentos\Domain\AvisoPagamento;
use Clube\Modules\Pagamentos\Domain\GatewayPagamento;
use Clube\Modules\Pagamentos\Domain\PagamentoADevolver;
use Clube\Modules\Pagamentos\Domain\PagamentoConfirmado;
use Clube\Modules\Pagamentos\Domain\PagamentoDivergente;
use Clube\Modules\Pagamentos\Domain\PagamentoRecusado;
use Clube\Modules\Pagamentos\Domain\PagamentoRepository;

/**
 * Caso de uso: tratar o aviso do provedor — a ÚNICA forma de um pagamento ser
 * dado como pago (a volta da pessoa ao site nunca confirma nada).
 *
 * Idempotente: provedores reenviam avisos; o repetido não tem efeito.
 */
final class ProcessarAviso
{
    public function __construct(
        private readonly GatewayPagamento $gateway,
        private readonly PagamentoRepository $pagamentos,
        private readonly InscricaoRepository $inscricoes,
        private readonly EventoRepository $eventos,
        private readonly Transacao $transacao,
        private readonly EventDispatcher $events,
    ) {
    }

    /**
     * @param array<string,string> $cabecalhos nomes em minúsculas
     * @throws AvisoInvalido
     */
    public function executar(string $corpo, array $cabecalhos): void
    {
        $aviso = $this->gateway->lerAviso($corpo, $cabecalhos);

        $pagamento = $this->pagamentos->porReferencia($aviso->referencia);
        if ($pagamento === null || $pagamento->provedor !== $this->gateway->provedor()) {
            throw new AvisoInvalido('Referência de pagamento desconhecida.');
        }

        $inscricao = $this->inscricoes->porId($pagamento->inscricaoId);
        $eventoId = $inscricao?->eventoId() ?? 0;
        $titulo = $this->eventos->porId($eventoId)?->titulo() ?? 'evento removido';
        $valor = $pagamento->valor->formatado();

        if (!$aviso->aprovado) {
            if ($this->pagamentos->marcarRecusado($aviso->referencia)) {
                $this->events->dispatch(new PagamentoRecusado($aviso->referencia, $titulo, $valor));
            }

            return;
        }

        if ($this->valorDiverge($aviso, $pagamento->valor->centavos())) {
            $this->events->dispatch(
                new PagamentoDivergente($aviso->referencia, $titulo, $valor, $aviso->valor->formatado())
            );

            return;
        }

        // Pagamento e inscrição mudam juntos, ou nenhum dos dois muda.
        [$registrado, $confirmou] = $this->transacao->executar(function () use ($pagamento): array {
            if (!$this->pagamentos->marcarPago($pagamento->referencia)) {
                return [false, false];
            }

            // Outra cobrança que tenha ficado em aberto perde o sentido.
            $this->pagamentos->cancelarEmAberto($pagamento->inscricaoId);

            return [true, $this->inscricoes->confirmarPendente($pagamento->inscricaoId)];
        });

        if (!$registrado) {
            return; // aviso repetido
        }

        $this->events->dispatch(new PagamentoConfirmado($aviso->referencia, $titulo, $valor));
        $this->events->dispatch(
            $confirmou
                ? new InscricaoConfirmada($pagamento->inscricaoId, $eventoId, $titulo)
                : new PagamentoADevolver($aviso->referencia, $titulo, $valor)
        );
    }

    private function valorDiverge(AvisoPagamento $aviso, int $esperado): bool
    {
        return $aviso->valor->centavos() !== $esperado;
    }
}
