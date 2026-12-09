<?php

declare(strict_types=1);

namespace Clube\Modules\Mensalidades\Infrastructure;

use Clube\Kernel\Module\DadosDeDemonstracao;
use Clube\Modules\Mensalidades\Application\ConferirMensalidades;
use Clube\Modules\Mensalidades\Domain\FonteDeMensalidades;
use Clube\Modules\Mensalidades\Domain\FonteForaDoAr;

final class MensalidadesDeDemonstracao implements DadosDeDemonstracao
{
    public function __construct(
        private readonly FonteDeMensalidades $fonte,
        private readonly ConferirMensalidades $conferir,
    ) {
    }

    public function ordem(): int
    {
        return 60; // depois dos associados
    }

    public function criar(): string
    {
        if (!$this->fonte->ligada()) {
            return 'Mensalidades: sem fonte configurada.';
        }
        try {
            $this->conferir->deTodos();
        } catch (FonteForaDoAr) {
            return 'Mensalidades: o simulador está "fora do ar".';
        }

        return 'Mensalidades conferidas no simulador.';
    }
}
