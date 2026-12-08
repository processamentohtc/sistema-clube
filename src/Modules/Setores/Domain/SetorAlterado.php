<?php

declare(strict_types=1);

namespace Clube\Modules\Setores\Domain;

use Clube\Kernel\Events\DomainEvent;
use Clube\Kernel\Events\Fato;

/**
 * Fato: um setor foi alterado. Entra na auditoria sozinho.
 */
final readonly class SetorAlterado implements DomainEvent
{
    /**
     * @param array<string,?string> $antes
     * @param array<string,?string> $depois
     */
    public function __construct(
        public int $setorId,
        public string $nome,
        public array $antes,
        public array $depois,
    ) {
    }

    public function descricaoAuditoria(): string
    {
        return sprintf('Setor "%s" foi alterado.', $this->nome);
    }

    public function fato(): Fato
    {
        return Fato::sobre('Alterou', 'Setor', $this->setorId, $this->nome, '/gestao/setores/' . $this->setorId)
            ->mudando($this->antes, $this->depois);
    }
}
