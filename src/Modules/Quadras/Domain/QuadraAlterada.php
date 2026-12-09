<?php

declare(strict_types=1);

namespace Clube\Modules\Quadras\Domain;

use Clube\Kernel\Events\DomainEvent;
use Clube\Kernel\Events\Fato;

/**
 * Fato: uma quadra foi alterada. Entra na auditoria sozinho.
 */
final readonly class QuadraAlterada implements DomainEvent
{
    /**
     * @param array<string,?string> $antes
     * @param array<string,?string> $depois
     */
    public function __construct(
        public int $quadraId,
        public string $nome,
        public array $antes,
        public array $depois,
    ) {
    }

    public function descricaoAuditoria(): string
    {
        return sprintf('Quadra "%s" foi alterada.', $this->nome);
    }

    public function fato(): Fato
    {
        return Fato::sobre('Alterou', 'Quadra', $this->quadraId, $this->nome, '/gestao/quadras/' . $this->quadraId)
            ->mudando($this->antes, $this->depois);
    }
}
