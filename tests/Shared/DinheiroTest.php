<?php

declare(strict_types=1);

namespace Clube\Tests\Shared;

use Clube\Shared\Dinheiro;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class DinheiroTest extends TestCase
{
    public function testInterpretaFormatoBrasileiroComVirgula(): void
    {
        self::assertSame(5000, Dinheiro::deTexto('50,00')->centavos());
        self::assertSame(123456, Dinheiro::deTexto('1.234,56')->centavos());
        self::assertSame(5000, Dinheiro::deTexto('R$ 50,00')->centavos());
    }

    public function testInterpretaInteiroEPontoDecimal(): void
    {
        self::assertSame(8000, Dinheiro::deTexto('80')->centavos());
        self::assertSame(8050, Dinheiro::deTexto('80.50')->centavos());
    }

    public function testPontoSeguidoDeTresDigitosEMilhar(): void
    {
        self::assertSame(123400, Dinheiro::deTexto('1.234')->centavos());
        self::assertSame(123456700, Dinheiro::deTexto('1.234.567')->centavos());
        self::assertSame(8050, Dinheiro::deTexto('80,5')->centavos());
    }

    public function testRecusaFormatosEstranhos(): void
    {
        foreach (['-5', '1e9', '1,234.56', '12.34.56', '1,2,3', '9999999999', '0x10', '5,001'] as $ruim) {
            try {
                Dinheiro::deTexto($ruim);
                self::fail("Deveria recusar {$ruim}");
            } catch (InvalidArgumentException) {
                self::addToAssertionCount(1);
            }
        }
    }

    public function testVazioEhZeroEGratuito(): void
    {
        $zero = Dinheiro::deTexto('');
        self::assertTrue($zero->ehZero());
        self::assertSame('Gratuito', $zero->formatado());
    }

    public function testFormatacaoEEmReais(): void
    {
        $valor = new Dinheiro(123456);
        self::assertSame('R$ 1.234,56', $valor->formatado());
        self::assertSame('1234.56', $valor->emReais());
    }

    public function testRecusaValorNegativo(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new Dinheiro(-1);
    }

    public function testRecusaTextoNaoNumerico(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Dinheiro::deTexto('grátis');
    }
}
