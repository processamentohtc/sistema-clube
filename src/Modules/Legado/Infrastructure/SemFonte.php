<?php

declare(strict_types=1);

namespace Clube\Modules\Legado\Infrastructure;

use Clube\Modules\Mensalidades\Domain\FonteDeMensalidades;
use Clube\Modules\Mensalidades\Domain\FonteForaDoAr;
use Clube\Modules\Mensalidades\Domain\RespostaDaFonte;

/**
 * O sistema em Delphi ainda não está ligado.
 */
final class SemFonte implements FonteDeMensalidades
{
    public function ligada(): bool
    {
        return false;
    }

    public function consultar(array $cpfs): RespostaDaFonte
    {
        throw new FonteForaDoAr('Nenhum sistema de mensalidades está configurado.');
    }
}
