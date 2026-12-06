<?php

declare(strict_types=1);

namespace Clube\Tests\Modules\Inscricoes;

use Clube\Kernel\Config\Config;
use Clube\Kernel\Database\Connection;
use Clube\Kernel\Database\Migrator;
use Clube\Kernel\Events\EventDispatcher;
use Clube\Modules\Eventos\Domain\Dinheiro;
use Clube\Modules\Eventos\Domain\Evento;
use Clube\Modules\Eventos\Domain\SituacaoEvento;
use Clube\Modules\Eventos\Infrastructure\PdoEventoRepository;
use Clube\Modules\Associados\Domain\Associado;
use Clube\Modules\Associados\Domain\Cpf;
use Clube\Modules\Associados\Infrastructure\PdoAssociadoRepository;
use Clube\Modules\Inscricoes\Application\CancelarInscricao;
use Clube\Modules\Inscricoes\Application\InscreverAssociado;
use Clube\Modules\Inscricoes\Domain\InscricaoCancelada;
use Clube\Modules\Inscricoes\Domain\InscricaoRealizada;
use Clube\Modules\Inscricoes\Domain\SituacaoInscricao;
use Clube\Modules\Inscricoes\Infrastructure\PdoInscricaoRepository;
use DomainException;
use PHPUnit\Framework\TestCase;

final class InscricaoTest extends TestCase
{
    private PdoEventoRepository $eventos;
    private PdoInscricaoRepository $inscricoes;
    private EventDispatcher $events;
    private InscreverAssociado $inscrever;
    private CancelarInscricao $cancelar;

    protected function setUp(): void
    {
        $raiz = dirname(__DIR__, 3);
        $config = new Config(['database' => ['dsn' => 'sqlite::memory:']], $raiz);
        $conexao = new Connection($config);
        (new Migrator($conexao, $raiz . '/database/migrations'))->run();

        // Dois associados reais (ids 1 e 2) — satisfazem a FK e refletem o uso real.
        $associados = new PdoAssociadoRepository($conexao);
        $associados->salvar(new Associado(id: null, nome: 'Carlos Andrade', cpf: new Cpf('529.982.247-25')));
        $associados->salvar(new Associado(id: null, nome: 'Ana Souza', cpf: new Cpf('168.995.350-09')));

        $this->eventos = new PdoEventoRepository($conexao);
        $this->inscricoes = new PdoInscricaoRepository($conexao);
        $this->events = new EventDispatcher();
        $this->inscrever = new InscreverAssociado($this->inscricoes, $this->eventos, $this->events);
        $this->cancelar = new CancelarInscricao($this->inscricoes, $this->eventos, $this->events);
    }

    private function criarEvento(
        int $taxaCentavos = 5000,
        ?int $vagas = null,
        string $inscricoesAte = '2099-01-01 00:00',
        string $situacao = 'publicado',
    ): int {
        $evento = new Evento(
            id: null,
            titulo: 'Torneio',
            inicioEm: new \DateTimeImmutable('2099-02-01 09:00'),
            taxaAssociado: new Dinheiro($taxaCentavos),
            taxaConvidado: new Dinheiro(0),
            inscricoesAte: new \DateTimeImmutable($inscricoesAte),
            vagas: $vagas,
            situacao: SituacaoEvento::from($situacao),
        );

        return $this->eventos->salvar($evento);
    }

    public function testInscricaoComTaxaFicaPendenteEEmiteEvento(): void
    {
        $capturado = null;
        $this->events->listen(
            InscricaoRealizada::class,
            function (InscricaoRealizada $e) use (&$capturado): void {
                $capturado = $e;
            }
        );

        $eventoId = $this->criarEvento(taxaCentavos: 5000);
        $id = $this->inscrever->executar($eventoId, 1);

        $inscricao = $this->inscricoes->porId($id);
        self::assertNotNull($inscricao);
        self::assertSame(SituacaoInscricao::Pendente, $inscricao->situacao());
        self::assertSame(5000, $inscricao->valor()->centavos());
        self::assertInstanceOf(InscricaoRealizada::class, $capturado);
    }

    public function testInscricaoGratuitaConfirmaNaHora(): void
    {
        $eventoId = $this->criarEvento(taxaCentavos: 0);
        $id = $this->inscrever->executar($eventoId, 1);

        self::assertSame(SituacaoInscricao::Confirmada, $this->inscricoes->porId($id)?->situacao());
    }

    public function testNaoPermiteInscricaoDuplicada(): void
    {
        $eventoId = $this->criarEvento();
        $this->inscrever->executar($eventoId, 1);

        $this->expectException(DomainException::class);
        $this->inscrever->executar($eventoId, 1);
    }

    public function testEventoComInscricoesEncerradasRecusa(): void
    {
        $eventoId = $this->criarEvento(inscricoesAte: '2000-01-01 00:00');

        $this->expectException(DomainException::class);
        $this->inscrever->executar($eventoId, 1);
    }

    public function testVagasEsgotadasVaoParaListaDeEspera(): void
    {
        $eventoId = $this->criarEvento(taxaCentavos: 0, vagas: 1);

        $primeira = $this->inscrever->executar($eventoId, 1);
        $segunda = $this->inscrever->executar($eventoId, 2);

        self::assertSame(SituacaoInscricao::Confirmada, $this->inscricoes->porId($primeira)?->situacao());
        self::assertSame(SituacaoInscricao::ListaEspera, $this->inscricoes->porId($segunda)?->situacao());
    }

    public function testCancelarPropriaInscricaoEmiteEvento(): void
    {
        $capturado = null;
        $this->events->listen(
            InscricaoCancelada::class,
            function (InscricaoCancelada $e) use (&$capturado): void {
                $capturado = $e;
            }
        );

        $eventoId = $this->criarEvento();
        $id = $this->inscrever->executar($eventoId, 1);

        $this->cancelar->executar($id, 1);

        self::assertSame(SituacaoInscricao::Cancelada, $this->inscricoes->porId($id)?->situacao());
        self::assertFalse($this->inscricoes->existeAtivaDoAssociado($eventoId, 1));
        self::assertInstanceOf(InscricaoCancelada::class, $capturado);
    }

    public function testNaoCancelaInscricaoDeOutroAssociado(): void
    {
        $eventoId = $this->criarEvento();
        $id = $this->inscrever->executar($eventoId, 1);

        $this->expectException(DomainException::class);
        $this->cancelar->executar($id, 2); // outro associado
    }

    public function testNaoCancelaInscricaoJaCancelada(): void
    {
        $eventoId = $this->criarEvento();
        $id = $this->inscrever->executar($eventoId, 1);
        $this->cancelar->executar($id, 1);

        $this->expectException(DomainException::class);
        $this->cancelar->executar($id, 1);
    }
}
