<?php

declare(strict_types=1);

namespace Clube\Modules\Reservas\Domain;

use Clube\Kernel\Events\DomainEvent;
use Clube\Kernel\Events\Fato;

/**
 * Fato: a equipe mudou as regras das reservas.
 */
final readonly class RegrasDeReservaAlteradas implements DomainEvent
{
    /**
     * @param array<string,string> $antes
     * @param array<string,string> $depois
     */
    public function __construct(
        public array $antes,
        public array $depois,
    ) {
    }

    public function descricaoAuditoria(): string
    {
        return 'Alterou as regras das reservas de quadra.';
    }

    public function fato(): Fato
    {
        return Fato::sobre('Alterou', 'Regras das reservas', null, 'Regras das reservas', '/gestao/reservas/regras')
            ->mudando($this->antes, $this->depois);
    }
}
