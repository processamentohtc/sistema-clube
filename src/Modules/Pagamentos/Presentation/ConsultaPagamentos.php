<?php

declare(strict_types=1);

namespace Clube\Modules\Pagamentos\Presentation;

use Clube\Modules\Pagamentos\Domain\GatewayPagamento;
use Clube\Modules\Pagamentos\Domain\PagamentoRepository;
use Clube\Modules\Pagamentos\Domain\SituacaoPagamento;

/**
 * O que as telas de OUTROS módulos podem perguntar sobre pagamentos. Chega a
 * elas como a variável global `pagamentos` do Twig — nula com o módulo desligado.
 */
final class ConsultaPagamentos
{
    public function __construct(
        private readonly GatewayPagamento $gateway,
        private readonly PagamentoRepository $pagamentos,
    ) {
    }

    public function online(): bool
    {
        return $this->gateway->disponivel();
    }

    /**
     * A última tentativa de pagar esta inscrição não foi aprovada?
     */
    public function naoAprovado(int $inscricaoId): bool
    {
        return $this->pagamentos->ultimoDaInscricao($inscricaoId)?->situacao === SituacaoPagamento::Recusado;
    }
}
