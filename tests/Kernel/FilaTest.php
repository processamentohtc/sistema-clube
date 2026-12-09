<?php

declare(strict_types=1);

namespace Clube\Tests\Kernel;

use Clube\Kernel\Config\Config;
use Clube\Kernel\Database\Connection;
use Clube\Kernel\Database\Transacao;
use Clube\Kernel\Tarefas\Fila;
use Clube\Kernel\Tarefas\NaoAdiantaRepetir;
use Clube\Kernel\Tarefas\TarefaReservada;
use Clube\Tests\BancoDeTeste;
use Clube\Tests\RelogioDeTeste;
use PHPUnit\Framework\TestCase;

final class FilaTest extends TestCase
{
    private Connection $conexao;
    private RelogioDeTeste $relogio;
    private Fila $fila;

    protected function setUp(): void
    {
        $this->conexao = BancoDeTeste::conexao();
        $this->relogio = new RelogioDeTeste('2026-12-08 12:00:00');
        $this->fila = new Fila($this->conexao, $this->relogio);
    }

    public function testEntregaNaOrdemUmaVezSo(): void
    {
        $this->fila->acrescentar('a', ['id' => 7, 'nome' => 'Ação']);
        $this->relogio->avancar(1);
        $this->fila->acrescentar('a');

        $primeira = $this->reservar();
        self::assertSame(['id' => 7, 'nome' => 'Ação'], $primeira->dados);
        $segunda = $this->reservar();
        self::assertSame([], $segunda->dados);
        self::assertNull($this->fila->reservar(['a']), 'As duas já têm quem faça.');

        $this->fila->concluir($primeira);
        $this->fila->concluir($segunda);
        self::assertSame(0, $this->fila->contarEsperando());
    }

    public function testSoExisteSeOFatoTambemFoiGravado(): void
    {
        try {
            (new Transacao($this->conexao))->executar(function (): void {
                $this->fila->acrescentar('a');
                throw new \RuntimeException('o resto falhou');
            });
        } catch (\RuntimeException) {
        }

        self::assertSame(0, $this->fila->contarEsperando());
    }

    public function testChaveRepetidaNaoDuplicaNemEstragaATransacaoDeQuemChamou(): void
    {
        $this->fila->acrescentar('a', chave: 'x');
        (new Transacao($this->conexao))->executar(function (): void {
            $this->fila->acrescentar('a', chave: 'x');
            $this->fila->acrescentar('a', chave: 'y');
        });

        self::assertSame(2, $this->fila->contarEsperando());
    }

    public function testTentaDeNovoCadaVezMaisTardeEDepoisChamaUmaPessoa(): void
    {
        $this->fila->acrescentar('a');
        $esperas = [];
        for ($i = 1; $i < Fila::TENTATIVAS; $i++) {
            self::assertTrue($this->fila->falhar($this->reservar(), new \RuntimeException('caiu')));
            $minutos = 0;
            while (!$this->disponivel()) {
                $this->relogio->avancar(60);
                $minutos++;
            }
            $esperas[] = $minutos;
        }
        self::assertSame([1, 2, 4, 8, 16, 32, 60], $esperas);

        self::assertFalse($this->fila->falhar($this->reservar(), new \RuntimeException('caiu de vez')));
        self::assertSame(1, $this->fila->contarParadas());
        self::assertSame('caiu de vez', $this->fila->paradas()[0]->erro);
        $this->relogio->avancar(86400);
        self::assertNull($this->fila->reservar(['a']), 'Parada espera uma pessoa.');
    }

    public function testQuandoNaoAdiantaRepetirParaNaHora(): void
    {
        $this->fila->acrescentar('a');

        self::assertFalse($this->fila->falhar($this->reservar(), new NaoAdiantaRepetir('corrija o cadastro')));
        self::assertSame(1, $this->fila->contarParadas());
    }

    public function testPedirDeNovoReanimaAParada(): void
    {
        $this->fila->acrescentar('a', chave: 'rotina');
        $this->fila->falhar($this->reservar(), new NaoAdiantaRepetir('x'));

        $this->fila->acrescentar('a', chave: 'rotina');
        self::assertSame([0, 1], [$this->fila->contarParadas(), $this->fila->contarEsperando()]);
        self::assertSame(1, $this->reservar()->tentativa, 'Com todas as tentativas de novo.');
    }

    public function testPedidaDuranteAExecucaoRodaOutraVez(): void
    {
        $this->fila->acrescentar('a', chave: 'x');
        $rodando = $this->reservar();
        $this->fila->acrescentar('a', chave: 'x'); // algo mudou depois que ela leu os dados

        $this->fila->concluir($rodando);
        $this->fila->concluir($this->reservar());
        self::assertNull($this->fila->reservar(['a']));
    }

    public function testQuemCaiuNoMeioPerdeAVez(): void
    {
        $this->fila->acrescentar('a');
        $caiu = $this->reservar();
        $this->relogio->avancar(1801);
        $outro = $this->reservar();

        $this->fila->concluir($caiu); // voltou, mas a tarefa não é mais dele
        self::assertSame(1, $this->fila->contarEsperando());
        $this->fila->concluir($outro);
        self::assertSame(0, $this->fila->contarEsperando());
    }

    public function testTarefaQueSempreDerrubaOProcessoAcabaParando(): void
    {
        $this->fila->acrescentar('a');
        for ($i = 0; $i < Fila::TENTATIVAS; $i++) {
            $this->reservar();
            $this->relogio->avancar(1801);
        }

        self::assertNull($this->fila->reservar(['a']));
        self::assertStringContainsString('interrompida todas as vezes', $this->fila->paradas()[0]->erro);
    }

    public function testTarefaDeModuloDesligadoEsperaQuieta(): void
    {
        $this->fila->acrescentar('de.outro');

        self::assertNull($this->fila->reservar(['a']));
        self::assertNull($this->fila->reservar([]));
        self::assertSame(1, $this->fila->contarEsperando());
    }

    /**
     * O pior instante: outro processo pega a tarefa depois que este a viu e antes de reservá-la.
     */
    public function testQuemChegaUmInstanteDepoisFicaSemEla(): void
    {
        $this->fila->acrescentar('a');
        $outroPegou = null;
        $relogio = new class ($this->relogio, function () use (&$outroPegou): void {
            $outroPegou = $this->fila->reservar(['a']);
        }) implements \Psr\Clock\ClockInterface {
            private int $leituras = 0;

            public function __construct(private readonly RelogioDeTeste $relogio, private readonly \Closure $noMeio)
            {
            }

            public function now(): \DateTimeImmutable
            {
                if (++$this->leituras === 2) { // a primeira é ao procurar; a segunda, ao reservar
                    ($this->noMeio)();
                }

                return $this->relogio->now();
            }
        };

        self::assertNull((new Fila($this->conexao, $relogio))->reservar(['a']));
        self::assertNotNull($outroPegou);
    }

    /**
     * Quatro processos de verdade disputam as mesmas tarefas: nenhuma é feita duas vezes nem esquecida.
     */
    public function testProcessosSimultaneosNaoFazemAMesma(): void
    {
        $banco = BancoDeTeste::vazio();
        $arquivo = null;
        if ($banco['dsn'] === 'sqlite::memory:') {
            $arquivo = sys_get_temp_dir() . '/clube-fila-' . bin2hex(random_bytes(4)) . '.sqlite';
            $banco['dsn'] = 'sqlite:' . $arquivo;
        }
        $conexao = new Connection(new Config(['database' => $banco], dirname(__DIR__, 2)));
        BancoDeTeste::migrar($conexao);
        $fila = new Fila($conexao, new RelogioDeTeste('2020-01-01 00:00:00'));
        for ($i = 1; $i <= 60; $i++) {
            $fila->acrescentar('a', ['numero' => $i]);
        }

        $processos = [];
        for ($i = 0; $i < 4; $i++) {
            $processo = proc_open(
                [PHP_BINARY, __DIR__ . '/apoio/trabalhar_na_fila.php'],
                [1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
                $saidas,
                null,
                ['FILA_BANCO' => json_encode($banco, JSON_THROW_ON_ERROR)] + getenv(),
            );
            self::assertIsResource($processo);
            $processos[] = [$processo, $saidas];
        }
        $feitas = [];
        foreach ($processos as [$processo, $saidas]) {
            $numeros = trim((string) stream_get_contents($saidas[1]));
            $erros = (string) stream_get_contents($saidas[2]);
            self::assertSame(0, proc_close($processo), $numeros . $erros);
            $feitas = [...$feitas, ...array_filter(explode(' ', $numeros), static fn (string $n): bool => $n !== '')];
        }

        sort($feitas, SORT_NUMERIC);
        self::assertSame(array_map(strval(...), range(1, 60)), $feitas);
        self::assertSame(0, $fila->contarEsperando());

        $conexao->db()->close();
        if ($arquivo !== null) {
            unset($fila, $conexao);
            gc_collect_cycles();
            @unlink($arquivo);
        }
    }

    private function reservar(): TarefaReservada
    {
        $tarefa = $this->fila->reservar(['a']);
        self::assertNotNull($tarefa);

        return $tarefa;
    }

    private function disponivel(): bool
    {
        return (int) $this->conexao->db()->fetchOne(
            'SELECT COUNT(*) FROM tarefas WHERE proxima_em <= ?',
            [$this->relogio->now()->format('Y-m-d H:i:s')],
        ) > 0;
    }
}
