<?php

declare(strict_types=1);

namespace Clube\Modules\Pagamentos\Domain;

use Clube\Kernel\Events\DomainEvent;
use Clube\Kernel\Events\Fato;

/**
 * Evento de domínio: a pessoa pediu para pagar a taxa de uma inscrição.
 */
final readonly class PagamentoIniciado implements DomainEvent
{
    public function __construct(
        public string $referencia,
        public string $eventoTitulo,
        public string $valor,
    ) {
    }

    public function descricaoAuditoria(): string
    {
        return sprintf('Pagamento de %s para o evento "%s" foi iniciado.', $this->valor, $this->eventoTitulo);
    }

    public function fato(): Fato
    {
        return Fato::sobre('Iniciou pagamento', 'Pagamento', $this->referencia, $this->valor . ' · ' . $this->eventoTitulo);
    }
}
