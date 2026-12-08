<?php

declare(strict_types=1);

namespace Clube\Modules\Pagamentos\Domain;

use Clube\Kernel\Events\DomainEvent;
use Clube\Kernel\Events\Fato;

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

    public function fato(): Fato
    {
        return Fato::sobre('Pagamento não aprovado', 'Pagamento', $this->referencia, $this->valor . ' · ' . $this->eventoTitulo);
    }
}
