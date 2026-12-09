<?php

declare(strict_types=1);

namespace Clube\Tests\Kernel;

use Clube\Kernel\Http\Rede;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class RedeTest extends TestCase
{
    #[DataProvider('casos')]
    public function testContem(string $rede, string $ip, bool $esperado): void
    {
        self::assertSame($esperado, (new Rede($rede))->contem($ip));
    }

    /**
     * @return iterable<array{string, string, bool}>
     */
    public static function casos(): iterable
    {
        yield ['192.168.0.0/24', '192.168.0.200', true];
        yield ['192.168.0.0/24', '192.168.1.1', false];
        yield ['192.168.0.0/23', '192.168.1.1', true];
        yield ['10.0.0.0/8, 192.168.0.7', '192.168.0.7', true];
        yield ['10.0.0.0/8, 192.168.0.7', '192.168.0.8', false];
        yield ['10.0.0.0/8', '::ffff:10.1.2.3', true];
        yield ['fd00::/8', 'fd12:3456::1', true];
        yield ['fd00::/8', 'fe80::1', false];
        yield ['192.168.0.0/24', 'desconhecido', false];
        yield ['0.0.0.0/0', '2001:db8::1', false];
        yield ['', '10.0.0.1', false];
    }

    #[DataProvider('erradas')]
    public function testRedeErradaNaoPassaPorVazia(string $rede): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new Rede($rede);
    }

    /**
     * @return iterable<array{string}>
     */
    public static function erradas(): iterable
    {
        yield ['192.168.0'];
        yield ['192.168.0.0/33'];
        yield ['192.168.0.0/-1'];
        yield ['192.168.0.0/'];
        yield ['clube.com.br'];
    }
}
