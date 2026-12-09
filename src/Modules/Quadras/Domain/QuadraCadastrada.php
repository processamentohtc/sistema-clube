<?php

declare(strict_types=1);

namespace Clube\Modules\Quadras\Domain;

use Clube\Kernel\Events\DomainEvent;
use Clube\Kernel\Events\Fato;

/**
 * Fato: uma quadra foi cadastrada. Entra na auditoria sozinho.
 */
final readonly class QuadraCadastrada implements DomainEvent
{
    public function __construct(
        public int $quadraId,
        public string $nome,
    ) {
    }

    public function descricaoAuditoria(): string
    {
        return sprintf('Quadra "%s" foi cadastrada.', $this->nome);
    }

    public function fato(): Fato
    {
        return Fato::sobre('Cadastrou', 'Quadra', $this->quadraId, $this->nome, '/gestao/quadras/' . $this->quadraId);
    }
}
