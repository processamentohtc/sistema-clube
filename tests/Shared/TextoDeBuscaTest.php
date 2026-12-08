<?php

declare(strict_types=1);

namespace Clube\Tests\Shared;

use Clube\Shared\TextoDeBusca;
use PHPUnit\Framework\TestCase;

final class TextoDeBuscaTest extends TestCase
{
    public function testIgnoraAcentoMaiusculaEEspacoAMais(): void
    {
        self::assertSame("joao d'avila conceicao", TextoDeBusca::de("  JOÃO  D'Ávila\u{00A0}", 'Conceição'));
    }

    public function testCuringasDigitadosValemComoTexto(): void
    {
        self::assertSame('%100!%%a!_b!!%', TextoDeBusca::trecho('100% A_b!'));
    }

    public function testVariasPalavrasPodemTerOutrasNoMeio(): void
    {
        self::assertSame('%carlos%andrade%', TextoDeBusca::trecho(' Carlos  Andrade '));
        self::assertTrue(TextoDeBusca::acha('carlos ANDRADE', 'Carlos Eduardo de Andrade'));
        self::assertTrue(TextoDeBusca::acha('', 'Qualquer um'));
        self::assertFalse(TextoDeBusca::acha('carlos souza', 'Carlos Eduardo de Andrade'));
        self::assertFalse(TextoDeBusca::acha('a.b(', 'a+b'));
    }
}
