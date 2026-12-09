<?php

declare(strict_types=1);

namespace Clube\Tests\Kernel;

use Clube\Kernel\Config\Config;
use Clube\Kernel\Http\Middleware\ExigirEnderecoOficial;
use Clube\Kernel\Support\EnderecoOficial;
use Nyholm\Psr7\Factory\Psr17Factory;
use Nyholm\Psr7\Response;
use Nyholm\Psr7\ServerRequest;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

final class EnderecoOficialTest extends TestCase
{
    #[DataProvider('enderecosRecusados')]
    public function testSoAceitaEsquemaNomeEPorta(string $url): void
    {
        self::assertFalse((new EnderecoOficial(new Config(['app' => ['url' => $url]], '')))->definido());
    }

    /**
     * @return iterable<array{string}>
     */
    public static function enderecosRecusados(): iterable
    {
        yield [''];
        yield ['sistema.clube.com.br'];
        yield ['https://clube.com.br/sistema'];
        yield ['https://usuario:senha@clube.com.br'];
        yield ['javascript:alert(1)'];
        yield ["https://clube.com.br\nX: y"];
    }

    public function testPeloEnderecoCertoAtendeEPedeSoHttps(): void
    {
        $resposta = $this->pedir('GET', 'https://sistema.clube.com.br/eventos', ['HTTPS' => 'on']);

        self::assertSame(200, $resposta->getStatusCode());
        self::assertStringContainsString('max-age=', $resposta->getHeaderLine('Strict-Transport-Security'));
    }

    /**
     * @param array<string,string> $servidor
     * @param array<string,string> $cabecalhos
     */
    #[DataProvider('chegadasErradas')]
    public function testLevaAoEnderecoCerto(string $metodo, string $url, array $servidor, array $cabecalhos, int $status, string $destino): void
    {
        $resposta = $this->pedir($metodo, $url, $servidor, $cabecalhos);

        self::assertSame([$status, $destino], [$resposta->getStatusCode(), $resposta->getHeaderLine('Location')]);
    }

    /**
     * @return iterable<string, array{string, string, array<string,string>, array<string,string>, int, string}>
     */
    public static function chegadasErradas(): iterable
    {
        $certo = 'https://sistema.clube.com.br';
        yield 'sem https' => ['GET', 'http://sistema.clube.com.br/eventos?quando=1', [], [], 301, $certo . '/eventos?quando=1'];
        yield 'por outro nome' => ['GET', 'https://10.0.0.5/entrar', ['HTTPS' => 'on'], [], 301, $certo . '/entrar'];
        yield 'nome forjado' => ['GET', 'https://golpe.exemplo/esqueci', ['HTTPS' => 'on'], [], 301, $certo . '/esqueci'];
        yield 'senha enviada sem https' => ['POST', 'http://sistema.clube.com.br/entrar', [], [], 303, $certo . '/'];
        yield 'duas barras não levam a outro site' => ['GET', 'http://sistema.clube.com.br//golpe.exemplo/x', [], [], 301, $certo . '/golpe.exemplo/x'];
        yield 'quem não é o proxy diz que é https' => ['GET', 'http://sistema.clube.com.br/', ['REMOTE_ADDR' => '203.0.113.9'], ['X-Forwarded-Proto' => 'https'], 301, $certo . '/'];
        yield 'o proxy diz que veio sem' => ['GET', 'http://sistema.clube.com.br/', ['REMOTE_ADDR' => '10.0.0.2'], ['X-Forwarded-Proto' => 'http'], 301, $certo . '/'];
    }

    public function testAtrasDeUmProxyDeclarado(): void
    {
        foreach ([['X-Forwarded-Proto' => 'https'], []] as $cabecalhos) { // sem o cabeçalho, não dá voltas
            self::assertSame(200, $this->pedir('GET', 'http://sistema.clube.com.br/', ['REMOTE_ADDR' => '10.0.0.2'], $cabecalhos)->getStatusCode());
        }
    }

    public function testEmDesenvolvimentoNaoAtrapalha(): void
    {
        self::assertSame(200, $this->pedir('GET', 'http://localhost:8080/', ambiente: 'local')->getStatusCode());
    }

    /**
     * @param array<string,string> $servidor
     * @param array<string,string> $cabecalhos
     */
    private function pedir(string $metodo, string $url, array $servidor = [], array $cabecalhos = [], string $ambiente = 'production'): ResponseInterface
    {
        $config = new Config(['app' => ['env' => $ambiente, 'url' => 'https://sistema.clube.com.br/', 'proxies' => '10.0.0.2']], '');
        $fim = new class () implements RequestHandlerInterface {
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                return new Response(200);
            }
        };

        return (new ExigirEnderecoOficial(new EnderecoOficial($config), $config, new Psr17Factory()))
            ->process(new ServerRequest($metodo, $url, $cabecalhos, null, '1.1', $servidor), $fim);
    }
}
