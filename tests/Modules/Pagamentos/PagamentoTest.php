<?php

declare(strict_types=1);

namespace Clube\Tests\Modules\Pagamentos;

use Clube\Kernel\Config\Config;
use Clube\Kernel\Database\Connection;
use Clube\Kernel\Database\Migrator;
use Clube\Kernel\Database\Transacao;
use Clube\Kernel\Events\DomainEvent;
use Clube\Kernel\Events\EventDispatcher;
use Clube\Modules\Associados\Domain\Associado;
use Clube\Modules\Associados\Domain\Cpf;
use Clube\Modules\Associados\Infrastructure\PdoAssociadoRepository;
use Clube\Modules\Eventos\Domain\Dinheiro;
use Clube\Modules\Eventos\Domain\Evento;
use Clube\Modules\Eventos\Domain\SituacaoEvento;
use Clube\Modules\Eventos\Infrastructure\PdoEventoRepository;
use Clube\Modules\Inscricoes\Domain\Inscricao;
use Clube\Modules\Inscricoes\Domain\InscricaoConfirmada;
use Clube\Modules\Inscricoes\Domain\SituacaoInscricao;
use Clube\Modules\Inscricoes\Infrastructure\PdoInscricaoRepository;
use Clube\Modules\Pagamentos\Application\IniciarPagamento;
use Clube\Modules\Pagamentos\Application\ProcessarAviso;
use Clube\Modules\Pagamentos\Domain\AvisoInvalido;
use Clube\Modules\Pagamentos\Domain\AvisoPagamento;
use Clube\Modules\Pagamentos\Domain\Cobranca;
use Clube\Modules\Pagamentos\Domain\FalhaNoGateway;
use Clube\Modules\Pagamentos\Domain\GatewayPagamento;
use Clube\Modules\Pagamentos\Domain\Pagamento;
use Clube\Modules\Pagamentos\Domain\PagamentoADevolver;
use Clube\Modules\Pagamentos\Domain\PagamentoConfirmado;
use Clube\Modules\Pagamentos\Domain\PagamentoDivergente;
use Clube\Modules\Pagamentos\Domain\PagamentoIniciado;
use Clube\Modules\Pagamentos\Domain\PagamentoRecusado;
use Clube\Modules\Pagamentos\Domain\SituacaoPagamento;
use Clube\Modules\Pagamentos\Infrastructure\GatewayIndisponivel;
use Clube\Modules\Pagamentos\Infrastructure\GatewaySimulado;
use Clube\Modules\Pagamentos\Infrastructure\PdoPagamentoRepository;
use DomainException;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;

final class PagamentoTest extends TestCase
{
    private Connection $conexao;
    private PdoEventoRepository $eventos;
    private PdoInscricaoRepository $inscricoes;
    private PdoPagamentoRepository $pagamentos;
    private GatewaySimulado $gateway;
    private EventDispatcher $events;
    private int $eventoId;

    /** @var list<class-string> */
    private array $disparados = [];

    protected function setUp(): void
    {
        $raiz = dirname(__DIR__, 3);
        $this->conexao = new Connection(new Config(['database' => ['dsn' => 'sqlite::memory:']], $raiz));
        (new Migrator($this->conexao, $raiz . '/database/migrations'))->run();

        $associados = new PdoAssociadoRepository($this->conexao);
        $associados->salvar(new Associado(id: null, nome: 'Carlos Andrade', cpf: new Cpf('529.982.247-25')));

        $this->eventos = new PdoEventoRepository($this->conexao);
        $this->inscricoes = new PdoInscricaoRepository($this->conexao);
        $this->pagamentos = new PdoPagamentoRepository($this->conexao);
        $this->gateway = new GatewaySimulado('segredo-de-teste');
        $this->events = new EventDispatcher();
        $this->events->listen(DomainEvent::class, function (DomainEvent $e): void {
            $this->disparados[] = $e::class;
        });

        $this->eventoId = $this->eventos->salvar($this->evento(null, SituacaoEvento::Publicado));
    }

    private function evento(?int $id, SituacaoEvento $situacao): Evento
    {
        return new Evento(
            id: $id,
            titulo: 'Torneio',
            inicioEm: new \DateTimeImmutable('2099-02-01 09:00'),
            taxaAssociado: new Dinheiro(5000),
            taxaConvidado: new Dinheiro(8000),
            situacao: $situacao,
        );
    }

    private function inscrever(SituacaoInscricao $situacao = SituacaoInscricao::Pendente): int
    {
        return $this->inscricoes->salvar(new Inscricao(null, $this->eventoId, 1, new Dinheiro(5000), $situacao));
    }

    private function iniciar(?GatewayPagamento $gateway = null): IniciarPagamento
    {
        return new IniciarPagamento(
            $this->pagamentos,
            $this->inscricoes,
            $this->eventos,
            $gateway ?? $this->gateway,
            $this->events,
            new NullLogger(),
        );
    }

    private function processar(): ProcessarAviso
    {
        return new ProcessarAviso(
            $this->gateway,
            $this->pagamentos,
            $this->inscricoes,
            $this->eventos,
            new Transacao($this->conexao),
            $this->events,
        );
    }

    private function avisar(string $referencia, bool $aprovado = true, int $centavos = 5000): void
    {
        $aviso = $this->gateway->montarAviso($referencia, $aprovado, $centavos);
        $this->processar()->executar($aviso['corpo'], $aviso['cabecalhos']);
    }

    private function abrirCobranca(int $inscricaoId): string
    {
        $this->iniciar()->doAssociado($inscricaoId, 1);
        $referencia = $this->pagamentos->emAbertoDaInscricao($inscricaoId)?->referencia;
        self::assertNotNull($referencia);

        return $referencia;
    }

    private function assertSituacoes(
        string $referencia,
        SituacaoPagamento $pagamento,
        int $inscricaoId,
        SituacaoInscricao $inscricao,
    ): void {
        self::assertSame($pagamento, $this->pagamentos->porReferencia($referencia)?->situacao);
        self::assertSame($inscricao, $this->inscricoes->porId($inscricaoId)?->situacao());
    }

    public function testPagamentoAprovadoConfirmaAInscricao(): void
    {
        $id = $this->inscrever();
        $referencia = $this->abrirCobranca($id);
        $this->assertSituacoes($referencia, SituacaoPagamento::Aguardando, $id, SituacaoInscricao::Pendente);

        $this->avisar($referencia);

        $this->assertSituacoes($referencia, SituacaoPagamento::Pago, $id, SituacaoInscricao::Confirmada);
        self::assertNotNull($this->pagamentos->porReferencia($referencia)?->pagoEm);
        self::assertSame(
            [PagamentoIniciado::class, PagamentoConfirmado::class, InscricaoConfirmada::class],
            $this->disparados,
        );
    }

    public function testAvisoRepetidoNaoTemEfeito(): void
    {
        $id = $this->inscrever();
        $referencia = $this->abrirCobranca($id);
        $this->avisar($referencia);
        $this->disparados = [];

        $this->avisar($referencia);
        $this->avisar($referencia, aprovado: false);

        self::assertSame([], $this->disparados);
        $this->assertSituacoes($referencia, SituacaoPagamento::Pago, $id, SituacaoInscricao::Confirmada);
    }

    public function testRecusadoMantemPendenteEPermiteNovaTentativa(): void
    {
        $id = $this->inscrever();
        $primeira = $this->abrirCobranca($id);
        $this->avisar($primeira, aprovado: false);

        $this->assertSituacoes($primeira, SituacaoPagamento::Recusado, $id, SituacaoInscricao::Pendente);
        self::assertContains(PagamentoRecusado::class, $this->disparados);

        $segunda = $this->abrirCobranca($id);
        self::assertNotSame($primeira, $segunda);

        // O provedor volta atrás e aprova a primeira: confirma e encerra a segunda.
        $this->avisar($primeira);
        $this->assertSituacoes($primeira, SituacaoPagamento::Pago, $id, SituacaoInscricao::Confirmada);
        self::assertSame(SituacaoPagamento::Cancelado, $this->pagamentos->porReferencia($segunda)?->situacao);

        // Se a segunda também for paga, o dinheiro é registrado e sinalizado.
        $this->disparados = [];
        $this->avisar($segunda);
        self::assertSame([PagamentoConfirmado::class, PagamentoADevolver::class], $this->disparados);
    }

    public function testClicarDuasVezesReaproveitaACobranca(): void
    {
        $id = $this->inscrever();

        self::assertSame($this->iniciar()->doAssociado($id, 1), $this->iniciar()->doAssociado($id, 1));
        self::assertCount(1, $this->pagamentos->doEvento($this->eventoId));
    }

    public function testAbrirSimultaneoNaoCriaSegundaCobranca(): void
    {
        $id = $this->inscrever();
        $a = $this->pagamentos->abrir(Pagamento::novo($id, new Dinheiro(5000), 'simulado'));
        $b = $this->pagamentos->abrir(Pagamento::novo($id, new Dinheiro(5000), 'simulado'));

        self::assertSame($a->referencia, $b->referencia);
    }

    public function testValorDivergenteNaoConfirma(): void
    {
        $id = $this->inscrever();
        $referencia = $this->abrirCobranca($id);

        $this->avisar($referencia, centavos: 1);

        $this->assertSituacoes($referencia, SituacaoPagamento::Aguardando, $id, SituacaoInscricao::Pendente);
        self::assertContains(PagamentoDivergente::class, $this->disparados);
    }

    public function testAvisoForjadoERecusado(): void
    {
        $id = $this->inscrever();
        $referencia = $this->abrirCobranca($id);
        $forjado = (new GatewaySimulado('outro-segredo'))->montarAviso($referencia, true, 5000);

        try {
            $this->processar()->executar($forjado['corpo'], $forjado['cabecalhos']);
            self::fail('Aviso forjado deveria ser recusado.');
        } catch (AvisoInvalido) {
            $this->assertSituacoes($referencia, SituacaoPagamento::Aguardando, $id, SituacaoInscricao::Pendente);
        }
    }

    public function testSemSegredoConfiguradoNenhumAvisoDeForaEAceito(): void
    {
        $corpo = '{"referencia":"pag_1","resultado":"aprovado","valor":5000}';

        $this->expectException(AvisoInvalido::class);
        (new GatewaySimulado(''))->lerAviso($corpo, ['x-assinatura' => hash_hmac('sha256', $corpo, '')]);
    }

    public function testReferenciaDesconhecidaERecusada(): void
    {
        $this->expectException(AvisoInvalido::class);
        $this->avisar('pag_inexistente');
    }

    public function testPagamentoDeInscricaoCanceladaFicaSinalizadoParaDevolucao(): void
    {
        $id = $this->inscrever();
        $referencia = $this->abrirCobranca($id);
        $this->inscricoes->cancelar($id);
        $this->pagamentos->cancelarEmAberto($id);

        $this->avisar($referencia);

        $this->assertSituacoes($referencia, SituacaoPagamento::Pago, $id, SituacaoInscricao::Cancelada);
        self::assertContains(PagamentoADevolver::class, $this->disparados);
        self::assertNotContains(InscricaoConfirmada::class, $this->disparados);
    }

    public function testNaoPagaInscricaoDeOutraPessoa(): void
    {
        $id = $this->inscrever();

        $this->expectException(DomainException::class);
        $this->iniciar()->doAssociado($id, 2);
    }

    public function testListaDeEsperaNaoPaga(): void
    {
        $id = $this->inscrever(SituacaoInscricao::ListaEspera);

        $this->expectException(DomainException::class);
        $this->iniciar()->doAssociado($id, 1);
    }

    public function testEventoCanceladoNaoRecebePagamento(): void
    {
        $id = $this->inscrever();
        $this->eventos->salvar($this->evento($this->eventoId, SituacaoEvento::Cancelado));

        $this->expectException(DomainException::class);
        $this->iniciar()->doAssociado($id, 1);
    }

    public function testSemProvedorNaoAbreCobranca(): void
    {
        $id = $this->inscrever();

        try {
            $this->iniciar(new GatewayIndisponivel())->doAssociado($id, 1);
            self::fail('Deveria informar que o pagamento online não está disponível.');
        } catch (DomainException) {
            self::assertSame([], $this->pagamentos->doEvento($this->eventoId));
        }
    }

    public function testFalhaDoProvedorPermiteTentarDeNovoComAMesmaReferencia(): void
    {
        $id = $this->inscrever();
        $foraDoAr = new class () implements GatewayPagamento {
            public function provedor(): string
            {
                return 'simulado';
            }

            public function disponivel(): bool
            {
                return true;
            }

            public function abrirCobranca(Pagamento $pagamento, string $descricao, string $caminhoRetorno): Cobranca
            {
                throw new FalhaNoGateway('fora do ar');
            }

            public function lerAviso(string $corpo, array $cabecalhos): AvisoPagamento
            {
                throw new AvisoInvalido('não usado');
            }
        };

        try {
            $this->iniciar($foraDoAr)->doAssociado($id, 1);
            self::fail('A falha do provedor deveria virar uma mensagem amigável.');
        } catch (DomainException) {
            $referencia = $this->pagamentos->emAbertoDaInscricao($id)?->referencia;
            self::assertSame($referencia, $this->abrirCobranca($id));
        }
    }
}
