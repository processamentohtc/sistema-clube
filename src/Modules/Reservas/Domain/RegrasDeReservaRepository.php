<?php

declare(strict_types=1);

namespace Clube\Modules\Reservas\Domain;

interface RegrasDeReservaRepository
{
    public function atuais(): RegrasDeReserva;

    public function salvar(RegrasDeReserva $regras): void;
}
