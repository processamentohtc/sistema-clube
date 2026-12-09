<?php

declare(strict_types=1);

namespace Clube\Modules\Reservas\Domain;

/**
 * Alguém ocupou o horário antes: o banco recusou a segunda reserva.
 */
final class HorarioOcupado extends \DomainException
{
    public function __construct()
    {
        parent::__construct('Este horário acabou de ser reservado por outra pessoa. Escolha outro, por favor.');
    }
}
