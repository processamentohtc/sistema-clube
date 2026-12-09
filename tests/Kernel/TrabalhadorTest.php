<?php

declare(strict_types=1);

namespace Clube\Tests\Kernel;

use Clube\Kernel\Application;
use Clube\Kernel\Tarefas\Fila;
use Clube\Kernel\Tarefas\RegistroDeTarefas;
use Clube\Kernel\Tarefas\Rotinas;
use Clube\Kernel\Tarefas\Tarefa;
use Clube\Kernel\Tarefas\Trabalhador;
use Clube\Tests\BancoDeTeste;
use Clube\Tests\RelogioDeTeste;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Psr\Log\NullLogger;

final class TrabalhadorTest extends TestCase
{
    private RelogioDeTeste $relogio;
    private Fila $fila;
    private RegistroDeTarefas $registro;
    private Rotinas $rotinas;
    private Trabalhador $trabalhador;

    /** @var list<string> */
    private array $feitas = [];

    protected function setUp(): void
    {
        $conexao = BancoDeTeste::conexao();
        $this->relogio = new RelogioDeTeste('2026-12-08 12:00:00');
        $this->fila = new Fila($conexao, $this->relogio);
        $this->registro = new RegistroDeTarefas($this->container());
        $this->rotinas = new Rotinas($this->registro, $this->fila, $conexao, $this->relogio);
        $this->trabalhador = new Trabalhador($this->fila, $this->rotinas, $this->registro, new NullLogger(), $this->relogio);
        $this->registro->registrar('boa', TarefaBoa::class);
        $this->registro->registrar('com.defeito', TarefaComDefeito::class);
    }

    public function testUmaComDefeitoNaoImpedeAsOutras(): void
    {
        $this->fila->acrescentar('com.defeito');
        $this->fila->acrescentar('boa');

        $resultado = $this->trabalhador->rodar();
        self::assertSame(1, $resultado['feitas']);
        self::assertSame(['com.defeito: quebrou (vai tentar de novo)'], $resultado['falhas']);
        self::assertSame(['boa'], $this->feitas);
    }

    public function testRotinaRodaNaPrimeiraVezEDepoisDeTemposEmTempos(): void
    {
        $this->registro->registrar('rotina', TarefaBoa::class, cadaMinutos: 60);
        $this->trabalhador->rodar();
        $this->trabalhador->rodar();
        self::assertCount(1, $this->feitas);

        $this->relogio->avancar(59 * 60);
        $this->trabalhador->rodar();
        self::assertCount(1, $this->feitas);

        $this->relogio->avancar(60);
        $this->trabalhador->rodar();
        self::assertCount(2, $this->feitas);
        self::assertEquals($this->relogio->now(), $this->rotinas->ultimaRodada());
    }

    public function testAuditoriaJaVemComHoraMarcada(): void
    {
        $rotinas = Application::bootstrap(dirname(__DIR__, 2))->get(RegistroDeTarefas::class)->rotinas();

        self::assertSame(1440, $rotinas['auditoria.conferir'] ?? null);
        self::assertSame(43200, $rotinas['auditoria.descartar'] ?? null);
    }

    private function container(): ContainerInterface
    {
        return new class (fn () => $this->feitas[] = 'boa') implements ContainerInterface {
            public function __construct(private readonly \Closure $anotar)
            {
            }

            public function get(string $id): Tarefa
            {
                return $id === TarefaBoa::class ? new TarefaBoa($this->anotar) : new TarefaComDefeito();
            }

            public function has(string $id): bool
            {
                return true;
            }
        };
    }
}
