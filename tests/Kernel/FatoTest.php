<?php

declare(strict_types=1);

namespace Clube\Tests\Kernel;

use Clube\Kernel\Events\Fato;
use PHPUnit\Framework\TestCase;

final class FatoTest extends TestCase
{
    public function testGuardaSoOQueMudou(): void
    {
        $fato = Fato::sobre('Alterou', 'Setor', 3, 'Bar')->mudando(
            ['Nome' => 'Bar', 'Ramal' => '12', 'Local' => '', 'Antigo' => 'x'],
            ['Nome' => 'Bar', 'Ramal' => '15', 'Local' => null, 'Novo' => 'y'],
        );

        self::assertSame([
            ['campo' => 'Ramal', 'antes' => '12', 'depois' => '15'],
            ['campo' => 'Antigo', 'antes' => 'x', 'depois' => null],
            ['campo' => 'Novo', 'antes' => null, 'depois' => 'y'],
        ], $fato->mudancas);
        self::assertFalse($fato->sensivel);
        self::assertSame(['3', true, 'porque sim'], [$fato->id, $fato->sensivel()->sensivel, $fato->porque('porque sim')->justificativa]);
    }
}
