<?php

declare(strict_types=1);

namespace Clube\Modules\Identidade\Domain;

use Clube\Kernel\Events\DomainEvent;

/**
 * Evento de domínio: uma pessoa entrou no sistema.
 */
final readonly class LoginRealizado implements DomainEvent
{
    public function __construct(public string $nome)
    {
    }

    public function descricaoAuditoria(): string
    {
        return sprintf('%s entrou no sistema.', $this->nome);
    }
}
