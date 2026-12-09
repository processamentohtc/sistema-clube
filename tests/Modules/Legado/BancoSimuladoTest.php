<?php

declare(strict_types=1);

namespace Clube\Tests\Modules\Legado;

use Clube\Modules\Legado\Domain\BancoDoLegado;
use Clube\Modules\Legado\Infrastructure\BancoSimulado;

final class BancoSimuladoTest extends ContratoDoBancoTestCase
{
    private string $arquivo;

    protected function setUp(): void
    {
        $this->arquivo = sys_get_temp_dir() . '/clube-simulador-' . bin2hex(random_bytes(4)) . '.json';
    }

    protected function tearDown(): void
    {
        @unlink($this->arquivo);
    }

    protected function banco(): BancoDoLegado
    {
        return new BancoSimulado($this->arquivo);
    }

    protected function foraDoAr(): BancoDoLegado
    {
        $banco = new BancoSimulado($this->arquivo);
        $banco->porNoAr(false);

        return $banco;
    }
}
