<?php

declare(strict_types=1);

namespace Clube\Tests\Kernel;

use Clube\Kernel\Config\Config;
use PHPUnit\Framework\TestCase;

final class ConfigTest extends TestCase
{
    public function testLeituraPorNotacaoDePonto(): void
    {
        $config = new Config(['app' => ['name' => 'Clube', 'debug' => true]], '/base');

        self::assertSame('Clube', $config->get('app.name'));
        self::assertTrue($config->get('app.debug'));
        self::assertSame('/base', $config->basePath);
    }

    public function testValorPadraoQuandoAusente(): void
    {
        $config = new Config([], '/base');

        self::assertSame('padrao', $config->get('app.inexistente', 'padrao'));
        self::assertNull($config->get('nao.existe'));
    }
}
