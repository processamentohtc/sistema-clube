<?php

declare(strict_types=1);

namespace Clube\Tests\Modules\Identidade;

use Clube\Kernel\Http\HttpKernel;
use Clube\Tests\Arquitetura\SistemaCompletoTestCase;
use Clube\Tests\RelogioDeTeste;
use Nyholm\Psr7\ServerRequest;
use Psr\Container\ContainerInterface;

/**
 * A sessão termina por falta de uso, e qualquer uso a renova, inclusive o "Continuar" da tela.
 */
final class SessaoTest extends SistemaCompletoTestCase
{
    private ContainerInterface $c;
    private RelogioDeTeste $relogio;

    protected function setUp(): void
    {
        parent::setUp();
        $this->relogio = new RelogioDeTeste('2026-12-08 12:00:00');
        $this->c = $this->subir(self::modulos(), $this->relogio);
        $this->agirComo($this->c, 'carlos@clube.test');
    }

    public function testTerminaPorFaltaDeUsoENaoVolta(): void
    {
        $this->relogio->avancar(120 * 60 + 1);

        self::assertSame(401, $this->abrir('/portal'));
        $this->relogio->avancar(-3600);
        self::assertSame(401, $this->abrir('/portal'), 'Terminada, não volta.');
    }

    public function testQuemUsaNaoPerdeASessao(): void
    {
        foreach (['/portal', '/sessao', '/portal/eventos', '/sessao'] as $endereco) {
            $this->relogio->avancar(110 * 60);
            self::assertSame(200, $this->abrir($endereco), $endereco);
        }
    }

    public function testAPaginaDizOPrazoSoAQuemEntrou(): void
    {
        self::assertStringContainsString('data-sessao-minutos="120"', $this->corpo('/portal'));
        $this->agirComo($this->c, null);
        self::assertStringNotContainsString('data-sessao-minutos', $this->corpo('/entrar'));
        self::assertSame(401, $this->abrir('/sessao'));
    }

    private function abrir(string $endereco): int
    {
        return $this->c->get(HttpKernel::class)->handle(new ServerRequest('GET', $endereco))->getStatusCode();
    }

    private function corpo(string $endereco): string
    {
        return (string) $this->c->get(HttpKernel::class)->handle(new ServerRequest('GET', $endereco))->getBody();
    }
}
