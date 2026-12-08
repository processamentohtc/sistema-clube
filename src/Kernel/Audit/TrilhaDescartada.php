<?php

declare(strict_types=1);

namespace Clube\Kernel\Audit;

use Clube\Kernel\Events\DomainEvent;
use Clube\Kernel\Events\Fato;

/**
 * Fato: registros que passaram do prazo de guarda foram apagados.
 */
final readonly class TrilhaDescartada implements DomainEvent
{
    public function __construct(
        public int $quantidade,
        public string $anterioresA,
    ) {
    }

    public function descricaoAuditoria(): string
    {
        return sprintf('%d registros da auditoria anteriores a %s foram descartados: o prazo de guarda terminou.', $this->quantidade, $this->anterioresA);
    }

    public function fato(): Fato
    {
        return Fato::sobre('Descartou', 'Auditoria', null, 'Registros anteriores a ' . $this->anterioresA)->sensivel();
    }
}
