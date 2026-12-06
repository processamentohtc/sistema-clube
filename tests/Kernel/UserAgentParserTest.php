<?php

declare(strict_types=1);

namespace Clube\Tests\Kernel;

use Clube\Kernel\Audit\UserAgentParser;
use PHPUnit\Framework\TestCase;

final class UserAgentParserTest extends TestCase
{
    private UserAgentParser $parser;

    protected function setUp(): void
    {
        $this->parser = new UserAgentParser();
    }

    public function testWindowsChromeDesktop(): void
    {
        $ua = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/123.0.0.0 Safari/537.36';
        $r = $this->parser->interpretar($ua);

        self::assertSame('Windows 10/11', $r['so']);
        self::assertSame('Chrome 123', $r['navegador']);
        self::assertSame('Desktop', $r['dispositivo']);
    }

    public function testIphoneSafariCelular(): void
    {
        $ua = 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.0 Mobile/15E148 Safari/604.1';
        $r = $this->parser->interpretar($ua);

        self::assertSame('iOS', $r['so']);
        self::assertSame('Safari 17', $r['navegador']);
        self::assertSame('Celular', $r['dispositivo']);
    }

    public function testEdgeNaoEhConfundidoComChrome(): void
    {
        $ua = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36 Edg/120.0.0.0';
        $r = $this->parser->interpretar($ua);

        self::assertSame('Edge 120', $r['navegador']);
    }

    public function testDesconhecido(): void
    {
        $r = $this->parser->interpretar('desconhecido');

        self::assertSame('Desconhecido', $r['so']);
        self::assertSame('Desconhecido', $r['navegador']);
        self::assertSame('Desconhecido', $r['dispositivo']);
    }
}
