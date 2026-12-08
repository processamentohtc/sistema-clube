<?php

declare(strict_types=1);

namespace Clube\Tests\Kernel;

use Clube\Kernel\Support\DataPorExtenso;
use Clube\Tests\RelogioDeTeste;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

final class DataPorExtensoTest extends TestCase
{
    private string $fuso;

    protected function setUp(): void
    {
        $this->fuso = date_default_timezone_get();
        date_default_timezone_set('America/Sao_Paulo');
    }

    protected function tearDown(): void
    {
        date_default_timezone_set($this->fuso);
    }

    #[TestWith(['2026-12-10 09:00', 'quinta, 10 de dezembro, às 9h'])]
    #[TestWith(['2026-12-12 13:30', 'sábado, 12 de dezembro, às 13h30'])]
    #[TestWith(['2027-01-01 01:05', 'sexta, 1º de janeiro de 2027, à 1h05'])]
    #[TestWith(['2026-12-10T12:00:00+00:00', 'quinta, 10 de dezembro, às 9h'])] // UTC vira hora do clube
    public function testComoAsPessoasFalam(string $data, string $esperado): void
    {
        $datas = new DataPorExtenso(new RelogioDeTeste('2026-12-08 10:00'));

        self::assertSame($esperado, str_replace("\u{a0}", ' ', $datas->quando(new \DateTimeImmutable($data))));
    }
}
