<?php

declare(strict_types=1);

namespace Clube\Tests\Kernel;

use Clube\Kernel\Support\Planilha;
use Nyholm\Psr7\Factory\Psr17Factory;
use PHPUnit\Framework\TestCase;

final class PlanilhaTest extends TestCase
{
    public function testAbreCertaNoExcelESemFormulas(): void
    {
        $resposta = (new Planilha(new Psr17Factory()))->baixar('lista.csv', ['Nome', 'Saldo'], [
            ['José "Zé"; Silva', -5],
            ['=HYPERLINK("http://mal.test")', null],
            [' +1', 0],
            ['@SUM(A1)', 1],
        ]);

        self::assertSame(
            "\u{FEFF}\"Nome\";\"Saldo\"\r\n"
            . "\"José \"\"Zé\"\"; Silva\";\"-5\"\r\n"
            . "\"'=HYPERLINK(\"\"http://mal.test\"\")\";\"\"\r\n"
            . "\"' +1\";\"0\"\r\n"
            . "\"'@SUM(A1)\";\"1\"\r\n",
            (string) $resposta->getBody(),
        );
        self::assertSame('attachment; filename="lista.csv"', $resposta->getHeaderLine('Content-Disposition'));
    }
}
