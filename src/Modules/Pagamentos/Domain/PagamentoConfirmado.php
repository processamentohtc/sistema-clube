<?php

declare(strict_types=1);

namespace Clube\Modules\Pagamentos\Domain;

use Clube\Kernel\Events\DomainEvent;
use Clube\Kernel\Events\Fato;

/**
 * Evento de domínio: o provedor confirmou o recebimento da taxa.
 */
final readonly class PagamentoConfirmado implements DomainEvent
{
    public function __construct(
        public string $referencia,
        public string $eventoTitulo,
        public string $valor,
    ) {
    }

    public function descricaoAuditoria(): string
    {
        return sprintf('Pagamento de %s para o evento "%s" foi confirmado pelo provedor.', $this->valor, $this->eventoTitulo);
    }

    public function fato(): Fato
    {
        return Fato::sobre('Recebeu pagamento', 'Pagamento', $this->referencia, $this->valor . ' · ' . $this->eventoTitulo);
    }
}
