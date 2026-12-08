<?php

declare(strict_types=1);

namespace Clube\Modules\Inscricoes\Domain;

use Clube\Kernel\Events\DomainEvent;
use Clube\Kernel\Events\Fato;

/**
 * Evento de domínio: uma inscrição pendente foi confirmada (taxa paga).
 */
final readonly class InscricaoConfirmada implements DomainEvent
{
    public function __construct(
        public int $inscricaoId,
        public int $eventoId,
        public string $eventoTitulo,
    ) {
    }

    public function descricaoAuditoria(): string
    {
        return sprintf('Inscrição no evento "%s" foi confirmada.', $this->eventoTitulo);
    }

    public function fato(): Fato
    {
        return Fato::sobre('Confirmou', 'Inscrição', $this->inscricaoId, $this->eventoTitulo, '/gestao/eventos/' . $this->eventoId . '/inscricoes');
    }
}
