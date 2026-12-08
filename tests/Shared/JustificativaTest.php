<?php

declare(strict_types=1);

namespace Clube\Tests\Shared;

use Clube\Shared\Justificativa;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

final class JustificativaTest extends TestCase
{
    public function testAceitaUmaFraseCurta(): void
    {
        self::assertSame('Pediu para sair.', (new Justificativa("  Pediu para sair.\n"))->valor);
    }

    #[TestWith([''])]
    #[TestWith(['ok'])]
    #[TestWith(['. . . . . . . . . . . .'])]
    public function testRecusaOQueNaoExplica(string $texto): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new Justificativa($texto);
    }
}
