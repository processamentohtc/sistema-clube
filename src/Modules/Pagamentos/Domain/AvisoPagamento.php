<?php

declare(strict_types=1);

namespace Clube\Modules\Pagamentos\Domain;

use Clube\Modules\Eventos\Domain\Dinheiro;

/**
 * Aviso de pagamento JÁ AUTENTICADO pelo gateway, traduzido para o vocabulário
 * do sistema. Só o gateway deve construí-lo a partir de dados externos.
 */
final readonly class AvisoPagamento
{
    public function __construct(
        public string $referencia,
        public bool $aprovado,
        public Dinheiro $valor,
    ) {
    }
}
