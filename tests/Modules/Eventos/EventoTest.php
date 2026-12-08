<?php

declare(strict_types=1);

namespace Clube\Tests\Modules\Eventos;

use Clube\Kernel\Config\Config;
use Clube\Kernel\Database\Connection;
use Clube\Kernel\Events\EventDispatcher;
use Clube\Modules\Eventos\Application\AtualizacaoEvento;
use Clube\Modules\Eventos\Application\CadastrarEvento;
use Clube\Modules\Eventos\Application\EditarEvento;
use Clube\Modules\Eventos\Application\ExcluirEvento;
use Clube\Modules\Eventos\Application\NovoEvento;
use Clube\Modules\Eventos\Domain\EventoAtualizado;
use Clube\Modules\Eventos\Domain\EventoCriado;
use Clube\Modules\Eventos\Domain\EventoExcluido;
use Clube\Modules\Eventos\Domain\SituacaoEvento;
use Clube\Modules\Eventos\Infrastructure\SqlEventoRepository;
use Clube\Tests\BancoDeTeste;
use DomainException;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class EventoTest extends TestCase
{
    private SqlEventoRepository $repositorio;
    private EventDispatcher $eventos;
    private CadastrarEvento $cadastrar;
    private EditarEvento $editar;
    private ExcluirEvento $excluir;

    protected function setUp(): void
    {
        $raiz = dirname(__DIR__, 3);
        $config = new Config(['database' => BancoDeTeste::vazio()], $raiz);
        $conexao = new Connection($config);
        BancoDeTeste::migrar($conexao);

        $this->repositorio = new SqlEventoRepository($conexao);
        $this->eventos = new EventDispatcher();
        $this->cadastrar = new CadastrarEvento($this->repositorio, $this->eventos);
        $this->editar = new EditarEvento($this->repositorio, $this->eventos);
        $this->excluir = new ExcluirEvento($this->repositorio, $this->eventos);
    }

    private function novoPublicado(string $titulo = 'Torneio de Verão'): int
    {
        return $this->cadastrar->executar(new NovoEvento(
            titulo: $titulo,
            inicioEm: '2027-01-15 09:00',
            taxaAssociado: '50,00',
            taxaConvidado: '80,00',
            descricao: 'Abertura da temporada.',
            local: 'Quadras centrais',
            inscricoesAte: '2027-01-10 23:59',
            vagas: 32,
            situacao: 'publicado',
        ));
    }

    public function testCriaEventoComTaxaEEmiteEvento(): void
    {
        $capturado = null;
        $this->eventos->listen(
            EventoCriado::class,
            function (EventoCriado $e) use (&$capturado): void {
                $capturado = $e;
            }
        );

        $id = $this->novoPublicado();

        $evento = $this->repositorio->porId($id);
        self::assertNotNull($evento);
        self::assertSame('Torneio de Verão', $evento->titulo());
        self::assertSame(5000, $evento->taxaAssociado()->centavos());
        self::assertSame(8000, $evento->taxaConvidado()->centavos());
        self::assertSame(32, $evento->vagas());
        self::assertSame(SituacaoEvento::Publicado, $evento->situacao());
        self::assertInstanceOf(EventoCriado::class, $capturado);
    }

    public function testTituloEhObrigatorio(): void
    {
        $this->expectException(DomainException::class);
        $this->cadastrar->executar(new NovoEvento(titulo: '   ', inicioEm: '2027-01-15 09:00'));
    }

    public function testDataInvalidaEhRecusada(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->cadastrar->executar(new NovoEvento(titulo: 'Festa', inicioEm: 'qualquer coisa'));
    }

    public function testApenasPublicadosAparecemNaDivulgacao(): void
    {
        $this->novoPublicado('Publicado');
        $this->cadastrar->executar(new NovoEvento(
            titulo: 'Rascunho interno',
            inicioEm: '2027-02-01 10:00',
            situacao: 'rascunho',
        ));

        $publicados = $this->repositorio->publicados();
        self::assertCount(1, $publicados);
        self::assertSame('Publicado', $publicados[0]->titulo());
        // A gestão enxerga os dois.
        self::assertCount(2, $this->repositorio->todos());
    }

    public function testEditarPublicaEEmiteAtualizado(): void
    {
        $id = $this->cadastrar->executar(new NovoEvento(
            titulo: 'Aulão',
            inicioEm: '2027-03-01 18:00',
            situacao: 'rascunho',
        ));

        $capturado = null;
        $this->eventos->listen(
            EventoAtualizado::class,
            function (EventoAtualizado $e) use (&$capturado): void {
                $capturado = $e;
            }
        );

        $this->editar->executar($id, new AtualizacaoEvento(
            titulo: 'Aulão de abertura',
            inicioEm: '2027-03-01 18:00',
            situacao: 'publicado',
        ));

        $evento = $this->repositorio->porId($id);
        self::assertNotNull($evento);
        self::assertSame('Aulão de abertura', $evento->titulo());
        self::assertSame(SituacaoEvento::Publicado, $evento->situacao());
        self::assertCount(1, $this->repositorio->publicados());
        self::assertInstanceOf(EventoAtualizado::class, $capturado);
    }

    public function testExclusaoEhLogicaEEmiteEvento(): void
    {
        $id = $this->novoPublicado();

        $capturado = null;
        $this->eventos->listen(
            EventoExcluido::class,
            function (EventoExcluido $e) use (&$capturado): void {
                $capturado = $e;
            }
        );

        $this->excluir->executar($id, 'Cadastrado por engano.');

        self::assertNull($this->repositorio->porId($id));
        self::assertSame([], $this->repositorio->todos());
        self::assertSame([], $this->repositorio->publicados());
        self::assertInstanceOf(EventoExcluido::class, $capturado);
    }

    public function testExcluirInexistenteLancaExcecao(): void
    {
        $this->expectException(DomainException::class);
        $this->excluir->executar(9999, 'Cadastrado por engano.');
    }
}
