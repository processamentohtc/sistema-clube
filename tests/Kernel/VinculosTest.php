<?php

declare(strict_types=1);

namespace Clube\Tests\Kernel;

use Clube\Kernel\Integracao\Vinculos;
use Clube\Kernel\Support\Relogio;
use Clube\Tests\BancoDeTeste;
use PHPUnit\Framework\TestCase;

final class VinculosTest extends TestCase
{
    public function testUmParaUmPorSistemaETipo(): void
    {
        $vinculos = new Vinculos(BancoDeTeste::conexao(), new Relogio());

        self::assertTrue($vinculos->ligar('legado', 'associado', '000457', 1));
        self::assertTrue($vinculos->ligar('legado', 'associado', '000457', 1), 'Repetir não faz mal.');
        self::assertFalse($vinculos->ligar('legado', 'associado', '000457', 2), 'Já tem dono.');
        self::assertTrue($vinculos->ligar('catraca', 'associado', '000457', 2), 'Outro sistema, outra numeração.');
        self::assertTrue($vinculos->ligar('legado', 'associado', '000999', 1), 'Recadastrado lá: troca.');

        self::assertSame([1 => '000999'], $vinculos->externos('legado', 'associado', [1, 2]));
        $vinculos->desligar('legado', 'associado', 1);
        self::assertSame([], $vinculos->externos('legado', 'associado', [1, 2]));
        self::assertSame([2 => '000457'], $vinculos->externos('catraca', 'associado', [2]));
    }
}
