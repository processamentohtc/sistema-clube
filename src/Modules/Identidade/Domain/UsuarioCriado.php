<?php

declare(strict_types=1);

namespace Clube\Modules\Identidade\Domain;

use Clube\Kernel\Events\DomainEvent;

/**
 * Fato: alguém ganhou uma conta.
 */
final readonly class UsuarioCriado implements DomainEvent
{
    public function __construct(
        public string $nome,
        public string $acesso,
    ) {
    }

    public function descricaoAuditoria(): string
    {
        return sprintf('Conta criada para %s (%s).', $this->nome, $this->acesso);
    }
}
