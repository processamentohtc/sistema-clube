<?php

declare(strict_types=1);

namespace Clube\Modules\Auditoria\Domain;

use Clube\Kernel\Events\DomainEvent;
use Clube\Kernel\Events\Fato;

/**
 * Fato: alguém levou parte da trilha para fora do sistema.
 */
final readonly class AuditoriaExportada implements DomainEvent
{
    public function __construct(
        public string $formato,
        public int $registros,
        public string $filtro,
    ) {
    }

    public function descricaoAuditoria(): string
    {
        return sprintf('Auditoria exportada em %s: %d registros (%s).', $this->formato, $this->registros, $this->filtro);
    }

    public function fato(): Fato
    {
        return Fato::sobre('Exportou', 'Auditoria', null, $this->filtro)->sensivel();
    }
}
