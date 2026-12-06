<?php

declare(strict_types=1);

namespace Clube\Tests\Modules\Associados;

use Clube\Modules\Associados\Domain\Cpf;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class CpfTest extends TestCase
{
    public function testAceitaCpfValidoENormaliza(): void
    {
        $cpf = new Cpf('529.982.247-25');

        self::assertSame('52998224725', $cpf->valor());
        self::assertSame('529.982.247-25', $cpf->formatado());
    }

    public function testRejeitaDigitosRepetidos(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new Cpf('111.111.111-11');
    }

    public function testRejeitaCpfComDigitoVerificadorErrado(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new Cpf('529.982.247-24');
    }
}
