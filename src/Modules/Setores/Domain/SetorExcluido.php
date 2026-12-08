<?php

declare(strict_types=1);

namespace Clube\Modules\Setores\Domain;

use Clube\Kernel\Events\DomainEvent;
use Clube\Kernel\Events\Fato;

/**
 * Fato: um setor foi excluído. Entra na auditoria sozinho.
 */
final readonly class SetorExcluido implements DomainEvent
{
    public function __construct(
        public int $setorId,
        public string $nome,
    ) {
    }

    public function descricaoAuditoria(): string
    {
        return sprintf('Setor "%s" foi excluído.', $this->nome);
    }

    public function fato(): Fato
    {
        return Fato::sobre('Excluiu', 'Setor', $this->setorId, $this->nome)->sensivel();
    }
}
