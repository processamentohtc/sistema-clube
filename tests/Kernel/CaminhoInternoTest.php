<?php

declare(strict_types=1);

namespace Clube\Tests\Kernel;

use Clube\Kernel\Entrada\CaminhoInterno;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

final class CaminhoInternoTest extends TestCase
{
    #[TestWith([true, '/portal'])]
    #[TestWith([true, '/portal/eventos/3'])]
    #[TestWith([true, '/convite/cvt_0a'])]
    #[TestWith([false, ''])]
    #[TestWith([false, 'portal'])]
    #[TestWith([false, 'https://mal.test'])]
    #[TestWith([false, '//mal.test'])]
    #[TestWith([false, '//mal'])]
    #[TestWith([false, '/\\mal'])]
    #[TestWith([false, '/portal//mal'])]
    #[TestWith([false, '/../segredo'])]
    #[TestWith([false, "/portal\n"])]
    #[TestWith([false, '/portal?x=1'])]
    #[TestWith([false, 'javascript:alert(1)'])]
    public function testSoAceitaTelasDesteSistema(bool $esperado, string $caminho): void
    {
        self::assertSame($esperado, CaminhoInterno::valido($caminho));
    }
}
