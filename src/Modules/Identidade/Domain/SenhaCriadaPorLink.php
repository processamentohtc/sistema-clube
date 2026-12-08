<?php

declare(strict_types=1);

namespace Clube\Modules\Identidade\Domain;

use Clube\Kernel\Events\DomainEvent;

/**
 * Fato: a pessoa usou o link e criou a senha.
 */
final readonly class SenhaCriadaPorLink implements DomainEvent
{
    public function __construct(
        public string $nome,
    ) {
    }

    public function descricaoAuditoria(): string
    {
        return sprintf('%s criou uma senha nova pelo link recebido. As sessões abertas foram encerradas.', $this->nome);
    }
}
