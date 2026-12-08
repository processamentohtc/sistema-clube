<?php

declare(strict_types=1);

namespace Clube\Modules\Identidade\Domain;

use Clube\Kernel\Events\DomainEvent;

/**
 * Fato: alguém gerou um link para outra pessoa criar a senha.
 */
final readonly class LinkDeSenhaGerado implements DomainEvent
{
    public function __construct(
        public string $nome,
    ) {
    }

    public function descricaoAuditoria(): string
    {
        return sprintf('Link para criar a senha gerado para %s.', $this->nome);
    }
}
