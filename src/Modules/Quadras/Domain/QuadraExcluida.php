<?php

declare(strict_types=1);

namespace Clube\Modules\Quadras\Domain;

use Clube\Kernel\Events\DomainEvent;
use Clube\Kernel\Events\Fato;

/**
 * Fato: uma quadra foi excluída. Entra na auditoria sozinho.
 */
final readonly class QuadraExcluida implements DomainEvent
{
    public function __construct(
        public int $quadraId,
        public string $nome,
    ) {
    }

    public function descricaoAuditoria(): string
    {
        return sprintf('Quadra "%s" foi excluída.', $this->nome);
    }

    public function fato(): Fato
    {
        return Fato::sobre('Excluiu', 'Quadra', $this->quadraId, $this->nome)->sensivel();
    }
}
