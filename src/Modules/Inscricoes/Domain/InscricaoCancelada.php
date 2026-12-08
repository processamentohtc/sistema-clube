<?php

declare(strict_types=1);

namespace Clube\Modules\Inscricoes\Domain;

use Clube\Kernel\Events\DomainEvent;
use Clube\Kernel\Events\Fato;

/**
 * Evento de domínio: uma inscrição foi cancelada. Auditado automaticamente
 * (cancelamentos são sensíveis — doc 15 §5).
 */
final readonly class InscricaoCancelada implements DomainEvent
{
    public function __construct(
        public int $inscricaoId,
        public int $eventoId,
        public string $eventoTitulo,
    ) {
    }

    public function descricaoAuditoria(): string
    {
        return sprintf('Inscrição no evento "%s" foi cancelada.', $this->eventoTitulo);
    }

    public function fato(): Fato
    {
        return Fato::sobre('Cancelou', 'Inscrição', $this->inscricaoId, $this->eventoTitulo, '/gestao/eventos/' . $this->eventoId . '/inscricoes')->sensivel();
    }
}
