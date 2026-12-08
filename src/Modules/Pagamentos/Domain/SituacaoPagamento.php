<?php

declare(strict_types=1);

namespace Clube\Modules\Pagamentos\Domain;

/**
 * Situação de um pagamento. "pago" é definitiva: nenhum aviso posterior a desfaz.
 */
enum SituacaoPagamento: string
{
    case Aguardando = 'aguardando';
    case Pago = 'pago';
    case Recusado = 'recusado';
    case Cancelado = 'cancelado';

    public function rotulo(): string
    {
        return match ($this) {
            self::Aguardando => 'Aguardando pagamento',
            self::Pago => 'Pago',
            self::Recusado => 'Não aprovado',
            self::Cancelado => 'Cancelado',
        };
    }
}
