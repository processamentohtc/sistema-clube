<?php

declare(strict_types=1);

namespace Clube\Modules\Pagamentos\Domain;

use Clube\Kernel\Events\DomainEvent;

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
}
