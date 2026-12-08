<?php

declare(strict_types=1);

namespace Clube\Tests\Shared;

use Clube\Shared\Pagina;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

final class PaginaTest extends TestCase
{
    #[TestWith([1, 0, 1, null, null])]
    #[TestWith([1, 20, 1, null, null])]
    #[TestWith([1, 21, 2, null, 2])]
    #[TestWith([2, 45, 3, 1, 3])]
    #[TestWith([3, 45, 3, 2, null])]
    #[TestWith([900, 45, 3, 3, null])] // além do fim: "Anterior" volta para onde há algo
    public function testVizinhas(int $numero, int $total, int $ultima, ?int $anterior, ?int $proxima): void
    {
        $pagina = new Pagina([], $numero, $total);

        self::assertSame([$ultima, $anterior, $proxima], [$pagina->ultima(), $pagina->anterior(), $pagina->proxima()]);
    }

    public function testInicio(): void
    {
        self::assertSame([0, 0, 40], [Pagina::inicio(-3), Pagina::inicio(1), Pagina::inicio(3)]);
    }
}
