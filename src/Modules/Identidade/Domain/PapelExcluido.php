<?php

declare(strict_types=1);

namespace Clube\Modules\Identidade\Domain;

use Clube\Kernel\Events\DomainEvent;

/**
 * Fato: um papel deixou de existir.
 */
final readonly class PapelExcluido implements DomainEvent
{
    public function __construct(
        public string $papel,
    ) {
    }

    public function descricaoAuditoria(): string
    {
        return sprintf('Papel "%s" foi excluído.', $this->papel);
    }
}
