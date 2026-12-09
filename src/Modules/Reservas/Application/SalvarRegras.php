<?php

declare(strict_types=1);

namespace Clube\Modules\Reservas\Application;

use Clube\Kernel\Events\EventDispatcher;
use Clube\Modules\Reservas\Domain\RegrasDeReserva;
use Clube\Modules\Reservas\Domain\RegrasDeReservaAlteradas;
use Clube\Modules\Reservas\Domain\RegrasDeReservaRepository;

/**
 * Caso de uso: mudar as regras das reservas. Valem para as próximas; as feitas continuam.
 */
final class SalvarRegras
{
    public function __construct(
        private readonly RegrasDeReservaRepository $regras,
        private readonly EventDispatcher $events,
    ) {
    }

    public function executar(RegrasDeReserva $novas): void
    {
        $antes = $this->regras->atuais();
        if ($antes->paraAuditoria() === $novas->paraAuditoria()) {
            return;
        }
        $this->regras->salvar($novas);
        $this->events->dispatch(new RegrasDeReservaAlteradas($antes->paraAuditoria(), $novas->paraAuditoria()));
    }
}
