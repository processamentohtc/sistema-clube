<?php

declare(strict_types=1);

namespace Clube\Modules\Identidade\Domain;

use Clube\Kernel\Events\DomainEvent;

/**
 * Fato: os dados ou os papéis de uma conta mudaram.
 */
final readonly class UsuarioAlterado implements DomainEvent
{
    public function __construct(
        public string $nome,
        public string $mudancas,
    ) {
    }

    public function descricaoAuditoria(): string
    {
        return sprintf('Conta de %s alterada: %s.', $this->nome, $this->mudancas);
    }
}
