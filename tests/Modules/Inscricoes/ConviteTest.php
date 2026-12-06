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
use Clube\Modules\Inscricoes\Application\GerarTokenConvite;
use Clube\Modules\Inscricoes\Application\InscreverConvidado;
use Clube\Modules\Inscricoes\Domain\DadosConvidado;
use Clube\Modules\Inscricoes\Domain\InscricaoRealizada;
use Clube\Modules\Inscricoes\Domain\SituacaoInscricao;
use Clube\Modules\Inscricoes\Infrastructure\PdoInscricaoRepository;
use DomainException;
use PHPUnit\Framework\TestCase;

final class ConviteTest extends TestCase
{
    private PdoEventoRepository $eventos;
    private PdoInscricaoRepository $inscricoes;
    private EventDispatcher $events;
    private GerarTokenConvite $gerarToken;
    private InscreverConvidado $inscrever;

    protected function setUp(): void
    {
        $raiz = dirname(__DIR__, 3);
        $config = new Config(['database' => ['dsn' => 'sqlite::memory:']], $raiz);
        $conexao = new Connection($config);
        (new Migrator($conexao, $raiz . '/database/migrations'))->run();

        $this->eventos = new PdoEventoRepository($conexao);
        $this->inscricoes = new PdoInscricaoRepository($conexao);
        $this->events = new EventDispatcher();
        $this->gerarToken = new GerarTokenConvite($this->eventos);
        $this->inscrever = new InscreverConvidado($this->inscricoes, $this->eventos, $this->events);
    }

    private function criarEvento(
        int $taxaConvidado = 8000,
        ?int $vagas = null,
        string $inscricoesAte = '2099-01-01 00:00',
    ): int {
        $evento = new Evento(
            id: null,
            titulo: 'Torneio',
            inicioEm: new \DateTimeImmutable('2099-02-01 09:00'),
            taxaAssociado: new Dinheiro(5000),
            taxaConvidado: new Dinheiro($taxaConvidado),
            inscricoesAte: new \DateTimeImmutable($inscricoesAte),
            vagas: $vagas,
            situacao: SituacaoEvento::Publicado,
        );

        return $this->eventos->salvar($evento);
    }

    public function testGerarTokenCriaLinkEResolvePorToken(): void
    {
        $eventoId = $this->criarEvento();
        $token = $this->gerarToken->executar($eventoId);

        self::assertStringStartsWith('cvt_', $token);
        $resolvido = $this->eventos->porToken($token);
        self::assertNotNull($resolvido);
        self::assertSame($eventoId, $resolvido->id());
    }

    public function testRegenerarTokenInvalidaOAnterior(): void
    {
        $eventoId = $this->criarEvento();
        $antigo = $this->gerarToken->executar($eventoId);
        $novo = $this->gerarToken->executar($eventoId);

        self::assertNotSame($antigo, $novo);
        self::assertNull($this->eventos->porToken($antigo));
        self::assertNotNull($this->eventos->porToken($novo));
    }

    public function testInscreverConvidadoComConsentimentoEmiteEvento(): void
    {
        $capturado = null;
        $this->events->listen(
            InscricaoRealizada::class,
            function (InscricaoRealizada $e) use (&$capturado): void {
                $capturado = $e;
            }
        );

        $eventoId = $this->criarEvento(taxaConvidado: 8000);
        $id = $this->inscrever->executar(
            $eventoId,
            new DadosConvidado('Maria Visita', 'maria@exemplo.com', '11 98888-0000'),
            true,
        );

        $inscricao = $this->inscricoes->porId($id);
        self::assertNotNull($inscricao);
        self::assertTrue($inscricao->ehConvidado());
        self::assertNull($inscricao->associadoId());
        self::assertSame('Maria Visita', $inscricao->nomeConvidado());
        self::assertSame(8000, $inscricao->valor()->centavos());
        self::assertSame(SituacaoInscricao::Pendente, $inscricao->situacao());
        self::assertNotNull($inscricao->consentimentoEm());
        self::assertInstanceOf(InscricaoRealizada::class, $capturado);
    }

    public function testConvidadoGratuitoConfirmaNaHora(): void
    {
        $eventoId = $this->criarEvento(taxaConvidado: 0);
        $id = $this->inscrever->executar($eventoId, new DadosConvidado('Ana Grátis'), true);

        self::assertSame(SituacaoInscricao::Confirmada, $this->inscricoes->porId($id)?->situacao());
    }

    public function testSemConsentimentoRecusa(): void
    {
        $eventoId = $this->criarEvento();

        $this->expectException(DomainException::class);
        $this->inscrever->executar($eventoId, new DadosConvidado('João Sem Consentimento'), false);
    }

    public function testNomeDoConvidadoEhObrigatorio(): void
    {
        $this->expectException(DomainException::class);
        new DadosConvidado('   ');
    }

    public function testEventoComInscricoesEncerradasRecusa(): void
    {
        $eventoId = $this->criarEvento(inscricoesAte: '2000-01-01 00:00');

        $this->expectException(DomainException::class);
        $this->inscrever->executar($eventoId, new DadosConvidado('Atrasado'), true);
    }

    public function testVagasEsgotadasColocamConvidadoEmListaDeEspera(): void
    {
        $eventoId = $this->criarEvento(taxaConvidado: 0, vagas: 1);

        $primeira = $this->inscrever->executar($eventoId, new DadosConvidado('Primeiro'), true);
        $segunda = $this->inscrever->executar($eventoId, new DadosConvidado('Segundo'), true);

        self::assertSame(SituacaoInscricao::Confirmada, $this->inscricoes->porId($primeira)?->situacao());
        self::assertSame(SituacaoInscricao::ListaEspera, $this->inscricoes->porId($segunda)?->situacao());
    }
}
