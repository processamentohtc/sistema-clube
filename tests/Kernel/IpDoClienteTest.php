<?php

declare(strict_types=1);

namespace Clube\Tests\Kernel;

use Clube\Kernel\Config\Config;
use Clube\Kernel\Http\IpDoCliente;
use Nyholm\Psr7\ServerRequest;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class IpDoClienteTest extends TestCase
{
    #[DataProvider('casos')]
    public function testEndereco(string $esperado, string $conexao, string $encaminhado, string $proxies): void
    {
        $request = new ServerRequest(
            'GET',
            '/',
            ['X-Forwarded-For' => $encaminhado],
            null,
            '1.1',
            ['REMOTE_ADDR' => $conexao],
        );

        self::assertSame($esperado, (new IpDoCliente(new Config(['app' => ['proxies' => $proxies]], '')))->de($request));
    }

    /**
     * @return iterable<string, array{string, string, string, string}>
     */
    public static function casos(): iterable
    {
        yield 'direto' => ['203.0.113.1', '203.0.113.1', '', ''];
        yield 'cabeçalho forjado é ignorado' => ['203.0.113.1', '203.0.113.1', '1.2.3.4', ''];
        yield 'forjado, com proxy configurado' => ['203.0.113.1', '203.0.113.1', '1.2.3.4', '10.0.0.1'];
        yield 'atrás do proxy' => ['203.0.113.1', '10.0.0.1', '203.0.113.1', '10.0.0.1'];
        yield 'visitante tenta se passar por outro' => ['203.0.113.1', '10.0.0.1', '1.2.3.4, 203.0.113.1', '10.0.0.1'];
        yield 'dois proxies' => ['203.0.113.1', '10.0.0.1', '203.0.113.1, 10.0.0.2', '10.0.0.1, 10.0.0.2'];
        yield 'valor inválido' => ['10.0.0.1', '10.0.0.1', '<script>', '10.0.0.1'];
    }
}
