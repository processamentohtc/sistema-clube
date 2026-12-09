<?php

declare(strict_types=1);

namespace Clube\Kernel\Backup;

use Clube\Kernel\Events\DomainEvent;
use Clube\Kernel\Events\Fato;

/**
 * Evento: todos os dados do sistema foram copiados para um arquivo cifrado.
 */
final readonly class BackupFeito implements DomainEvent
{
    public function __construct(
        public string $arquivo,
        public int $registros,
    ) {
    }

    public function descricaoAuditoria(): string
    {
        return sprintf('Backup feito e conferido: %s (registros: %d).', $this->arquivo, $this->registros);
    }

    public function fato(): Fato
    {
        return Fato::sobre('Fez backup', 'Backup', null, $this->arquivo);
    }
}
