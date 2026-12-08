<?php

declare(strict_types=1);

namespace Clube\Modules\Pagamentos\Domain;

use Clube\Kernel\Events\DomainEvent;
use Clube\Kernel\Events\Fato;

/**
 * Evento de domínio: entrou dinheiro que não confirma inscrição nenhuma (inscrição
 * cancelada ou já paga). Alguém do clube precisa avaliar a devolução.
 */
final readonly class PagamentoADevolver implements DomainEvent
{
    public function __construct(
        public string $referencia,
        public string $eventoTitulo,
        public string $valor,
    ) {
    }

    public function descricaoAuditoria(): string
    {
        return sprintf(
            'Pagamento de %s para o evento "%s" foi recebido, mas a inscrição já estava cancelada ou paga. É preciso avaliar a devolução.',
            $this->valor,
            $this->eventoTitulo,
        );
    }

    public function fato(): Fato
    {
        return Fato::sobre('Avaliar devolução', 'Pagamento', $this->referencia, $this->valor . ' · ' . $this->eventoTitulo)->sensivel();
    }
}
