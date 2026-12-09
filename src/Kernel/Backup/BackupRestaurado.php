<?php

declare(strict_types=1);

namespace Clube\Kernel\Backup;

use Clube\Kernel\Events\DomainEvent;
use Clube\Kernel\Events\Fato;

/**
 * Evento: o sistema voltou a ser o que era em um backup. O que aconteceu depois dele não existe mais.
 */
final readonly class BackupRestaurado implements DomainEvent
{
    public function __construct(
        public string $arquivo,
        public string $feitoEm,
    ) {
    }

    public function descricaoAuditoria(): string
    {
        return sprintf('O sistema foi restaurado do backup %s, feito em %s. O que veio depois dele se perdeu.', $this->arquivo, $this->feitoEm);
    }

    public function fato(): Fato
    {
        return Fato::sobre('Restaurou backup', 'Backup', null, $this->arquivo)->sensivel();
    }
}
