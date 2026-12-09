<?php

declare(strict_types=1);

namespace Clube\Tests\Modules\Tarefas;

use Clube\Kernel\Audit\AuditConnection;
use Clube\Kernel\Audit\AuditSubscriber;
use Clube\Kernel\Events\EventDispatcher;
use Clube\Kernel\Http\HttpKernel;
use Clube\Kernel\Tarefas\Fila;
use Clube\Kernel\Tarefas\Trabalhador;
use Clube\Tests\Arquitetura\SistemaCompletoTestCase;
use Clube\Tests\RelogioDeTeste;
use Nyholm\Psr7\ServerRequest;
use Psr\Container\ContainerInterface;

/**
 * A tarefa 1, criada pelo preparo, está parada.
 */
final class TarefasTest extends SistemaCompletoTestCase
{
    private ContainerInterface $c;
    private RelogioDeTeste $relogio;
    private Fila $fila;

    protected function setUp(): void
    {
        parent::setUp();
        $this->relogio = new RelogioDeTeste((new \DateTimeImmutable('now', new \DateTimeZone('UTC')))->format('Y-m-d H:i:s'));
        $this->c = $this->subir(self::modulos(), $this->relogio);
        $this->c->get(AuditSubscriber::class)->subscribe($this->c->get(EventDispatcher::class));
        $this->fila = $this->c->get(Fila::class);
        $this->agirComo($this->c, 'admin@clube.test');
    }

    public function testAvisaMostraERepete(): void
    {
        self::assertStringContainsString('Uma tarefa automática parou e precisa de você.', $this->abrir('/associados'));
        self::assertStringContainsString('O outro sistema mudou de endereço.', $this->abrir('/gestao/tarefas'));

        self::assertSame(303, $this->enviar('/gestao/tarefas/1/repetir'));
        self::assertSame(0, $this->fila->contarParadas());
        self::assertStringContainsString('Nada parado', $this->abrir('/gestao/tarefas'));
        self::assertSame(404, $this->enviar('/gestao/tarefas/1/repetir'), 'Outra pessoa já resolveu.');
    }

    public function testDescartarExigeMotivoEFicaNaAuditoria(): void
    {
        self::assertSame(200, $this->enviar('/gestao/tarefas/1/descartar'));
        self::assertSame(1, $this->fila->contarParadas());

        self::assertSame(303, $this->enviar('/gestao/tarefas/1/descartar', ['justificativa' => 'Resolvido por telefone.']));
        self::assertSame(0, $this->fila->contarParadas());
        self::assertSame('Resolvido por telefone.', $this->c->get(AuditConnection::class)->db()
            ->fetchOne("SELECT justificativa FROM registros_auditoria WHERE tipo = 'dominio' ORDER BY id DESC LIMIT 1"));
    }

    public function testAvisaQuandoOServidorParaDeRodar(): void
    {
        self::assertStringNotContainsString('O servidor não roda', $this->abrir('/associados'));
        $this->c->get(Trabalhador::class)->rodar();
        $this->relogio->avancar(3000);
        self::assertStringNotContainsString('O servidor não roda', $this->abrir('/associados'));
        $this->relogio->avancar(1200);
        self::assertStringContainsString('O servidor não roda as tarefas automáticas desde', $this->abrir('/associados'));
    }

    public function testSoOAdministradorVeEResolve(): void
    {
        $this->agirComo($this->c, 'carlos@clube.test');

        self::assertSame(403, $this->enviar('/gestao/tarefas/1/repetir'));
        self::assertSame(1, $this->fila->contarParadas());
    }

    private function abrir(string $endereco): string
    {
        return (string) $this->c->get(HttpKernel::class)->handle(new ServerRequest('GET', $endereco))->getBody();
    }

    /**
     * @param array<string,string> $campos
     */
    private function enviar(string $endereco, array $campos = []): int
    {
        return $this->c->get(HttpKernel::class)->handle(
            (new ServerRequest('POST', $endereco, ['Sec-Fetch-Site' => 'same-origin']))->withParsedBody($campos)
        )->getStatusCode();
    }
}
