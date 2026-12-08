<?php

declare(strict_types=1);

namespace Clube\Modules\Pagamentos\Domain;

use Clube\Kernel\Events\DomainEvent;
use Clube\Kernel\Events\Fato;

/**
 * Evento de domínio: o provedor avisou um valor diferente do cobrado. Nada é
 * confirmado; o caso fica registrado para conferência.
 */
final readonly class PagamentoDivergente implements DomainEvent
{
    public function __construct(
        public string $referencia,
        public string $eventoTitulo,
        public string $valor,
        public string $valorInformado,
    ) {
    }

    public function descricaoAuditoria(): string
    {
        return sprintf(
            'Aviso de pagamento para o evento "%s" trouxe valor diferente do cobrado (esperado %s, informado %s). A inscrição não foi confirmada.',
            $this->eventoTitulo,
            $this->valor,
            $this->valorInformado,
        );
    }

    public function fato(): Fato
    {
        return Fato::sobre('Valor diferente', 'Pagamento', $this->referencia, $this->valor . ' · ' . $this->eventoTitulo)->mudando(['Valor' => $this->valor], ['Valor' => $this->valorInformado])->sensivel();
    }
}
