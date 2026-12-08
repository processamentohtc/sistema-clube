<?php

declare(strict_types=1);

namespace Clube\Modules\Setores\Domain;

use Clube\Kernel\Events\DomainEvent;

/**
 * Fato: um setor foi cadastrado. Entra na auditoria sozinho.
 */
final readonly class SetorCadastrado implements DomainEvent
{
    public function __construct(
        public int $setorId,
        public string $nome,
    ) {
    }

    public function descricaoAuditoria(): string
    {
        return sprintf('Setor "%s" foi cadastrado.', $this->nome);
    }
}
