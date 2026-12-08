<?php

declare(strict_types=1);

namespace Clube\Modules\Pagamentos\Domain;

use Clube\Kernel\Events\DomainEvent;

/**
 * Evento de domínio: o provedor informou que o pagamento não foi aprovado.
 */
final readonly class PagamentoRecusado implements DomainEvent
{
    public function __construct(
        public string $referencia,
        public string $eventoTitulo,
        public string $valor,
    ) {
    }

    public function descricaoAuditoria(): string
    {
        return sprintf('Pagamento de %s para o evento "%s" não foi aprovado pelo provedor.', $this->valor, $this->eventoTitulo);
    }
}
