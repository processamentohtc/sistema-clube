<?php

declare(strict_types=1);

namespace Clube\Modules\Identidade\Domain;

use Clube\Kernel\Events\DomainEvent;

/**
 * Evento de domínio: uma pessoa entrou no sistema.
 */
final readonly class LoginRealizado implements DomainEvent
{
    /**
     * @param list<string> $meios como ela provou quem é
     */
    public function __construct(
        public string $nome,
        public array $meios,
    ) {
    }

    public function descricaoAuditoria(): string
    {
        return sprintf('%s entrou no sistema (%s).', $this->nome, implode(' + ', $this->meios));
    }
}
