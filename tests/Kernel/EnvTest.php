<?php

declare(strict_types=1);

namespace Clube\Tests\Kernel;

use PHPUnit\Framework\TestCase;

final class EnvTest extends TestCase
{
    protected function tearDown(): void
    {
        putenv('CLUBE_TESTE_ENV');
        unset($_ENV['CLUBE_TESTE_ENV']);
    }

    /**
     * O .env só preenche $_ENV. Se a hospedagem define a variável, é ela que vale,
     * na web e na linha de comando; senão, o sistema usaria o banco errado em silêncio.
     */
    public function testAmbienteRealPrevaleceSobreOArquivoEnv(): void
    {
        $_ENV['CLUBE_TESTE_ENV'] = 'do arquivo';
        self::assertSame('do arquivo', env('CLUBE_TESTE_ENV'));

        putenv('CLUBE_TESTE_ENV=do ambiente');
        self::assertSame('do ambiente', env('CLUBE_TESTE_ENV'));
    }

    public function testValorPadraoEConversoes(): void
    {
        self::assertSame('padrão', env('CLUBE_TESTE_ENV', 'padrão'));

        $_ENV['CLUBE_TESTE_ENV'] = 'false';
        self::assertFalse(env('CLUBE_TESTE_ENV'));
    }
}
