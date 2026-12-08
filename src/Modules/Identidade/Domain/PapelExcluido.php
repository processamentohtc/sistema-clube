<?php

declare(strict_types=1);

namespace Clube\Modules\Identidade\Domain;

use Clube\Kernel\Events\DomainEvent;
use Clube\Kernel\Events\Fato;

/**
 * Fato: um papel deixou de existir.
 */
final readonly class PapelExcluido implements DomainEvent
{
    public function __construct(
        public int $papelId,
        public string $papel,
    ) {
    }

    public function descricaoAuditoria(): string
    {
        return sprintf('Papel "%s" foi excluído.', $this->papel);
    }

    public function fato(): Fato
    {
        return Fato::sobre('Excluiu', 'Papel', $this->papelId, $this->papel)->sensivel();
    }
}
