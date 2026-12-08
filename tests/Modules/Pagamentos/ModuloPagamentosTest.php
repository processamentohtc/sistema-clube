<?php

declare(strict_types=1);

namespace Clube\Tests\Modules\Pagamentos;

use Clube\Kernel\Config\Config;
use Clube\Kernel\Container\ContainerFactory;
use Clube\Kernel\Database\Connection;
use Clube\Kernel\Database\Migrator;
use Clube\Kernel\Events\EventDispatcher;
use Clube\Kernel\Http\HttpKernel;
use Clube\Kernel\Module\ModuleManager;
use Clube\Modules\Eventos\Domain\Dinheiro;
use Clube\Modules\Eventos\Domain\Evento;
use Clube\Modules\Eventos\Domain\EventoRepository;
use Clube\Modules\Eventos\Domain\SituacaoEvento;
use Clube\Modules\Inscricoes\Domain\DadosConvidado;
use Clube\Modules\Inscricoes\Domain\Inscricao;
use Clube\Modules\Inscricoes\Domain\InscricaoCancelada;
use Clube\Modules\Inscricoes\Domain\InscricaoRepository;
use Clube\Modules\Inscricoes\Domain\SituacaoInscricao;
use Clube\Modules\Inscricoes\InscricoesModule;
use Clube\Modules\Pagamentos\Domain\PagamentoRepository;
use Clube\Modules\Pagamentos\Infrastructure\GatewaySimulado;
use Clube\Modules\Pagamentos\PagamentosModule;
use Nyholm\Psr7\ServerRequest;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;

/**
 * O módulo pela porta HTTP, com banco em memória: ligado, desligado e em
 * ambiente de produção.
 */
final class ModuloPagamentosTest extends TestCase
{
    private const CODIGO = 'ins_00000000000000000000000000000001';

    /**
     * @param list<class-string> $modulos
     */
    private function subir(array $modulos, string $ambiente = 'testing'): ContainerInterface
    {
        $raiz = dirname(__DIR__, 3);
        $container = ContainerFactory::create(new Config([
            'app' => ['name' => 'Clube', 'env' => $ambiente, 'debug' => false],
            'database' => ['dsn' => 'sqlite::memory:'],
            'pagamentos' => ['provedor' => 'simulado', 'segredo' => 'segredo-de-teste'],
        ], $raiz));
        (new Migrator($container->get(Connection::class), $raiz . '/database/migrations'))->run();

        foreach ($modulos as $modulo) {
            $container->get(ModuleManager::class)->register($modulo);
        }

        $eventoId = $container->get(EventoRepository::class)->salvar(new Evento(
            id: null,
            titulo: 'Torneio',
            inicioEm: new \DateTimeImmutable('2099-02-01 09:00'),
            taxaAssociado: new Dinheiro(5000),
            taxaConvidado: new Dinheiro(8000),
            situacao: SituacaoEvento::Publicado,
        ));
        $container->get(InscricaoRepository::class)->salvar(new Inscricao(
            id: null,
            eventoId: $eventoId,
            associadoId: null,
            valor: new Dinheiro(8000),
            situacao: SituacaoInscricao::Pendente,
            convidado: new DadosConvidado('Roberto Lima'),
            codigo: self::CODIGO,
        ));

        return $container;
    }

    /**
     * @param array<string,string> $dados
     * @return array{0:int, 1:string, 2:string} status, corpo e Location
     */
    private function pedir(ContainerInterface $c, string $metodo, string $caminho, array $dados = []): array
    {
        $resposta = $c->get(HttpKernel::class)->handle(
            (new ServerRequest($metodo, $caminho, ['Sec-Fetch-Site' => 'same-origin']))->withParsedBody($dados)
        );

        return [$resposta->getStatusCode(), (string) $resposta->getBody(), $resposta->getHeaderLine('Location')];
    }

    public function testConvidadoPagaDePontaAPonta(): void
    {
        $c = $this->subir([InscricoesModule::class, PagamentosModule::class]);

        [$status, $corpo] = $this->pedir($c, 'GET', '/inscricao/' . self::CODIGO);
        self::assertSame(200, $status);
        self::assertStringContainsString('Pagar R$ 80,00', $corpo);

        [$status, , $pagina] = $this->pedir($c, 'POST', '/inscricao/' . self::CODIGO . '/pagar');
        self::assertSame(303, $status);
        self::assertStringStartsWith('/pagamento-simulado/pag_', $pagina);
        self::assertStringContainsString('Ambiente de teste', $this->pedir($c, 'GET', $pagina)[1]);

        [$status, , $retorno] = $this->pedir($c, 'POST', $pagina, ['resultado' => 'aprovado']);
        self::assertSame(303, $status);
        self::assertSame('/inscricao/' . self::CODIGO, $retorno);

        $corpo = $this->pedir($c, 'GET', $retorno)[1];
        self::assertStringContainsString('Inscrição confirmada', $corpo);
        self::assertStringNotContainsString('Pagar R$', $corpo);
    }

    public function testPagamentoNaoAprovadoEInformadoAPessoa(): void
    {
        $c = $this->subir([InscricoesModule::class, PagamentosModule::class]);

        $pagina = $this->pedir($c, 'POST', '/inscricao/' . self::CODIGO . '/pagar')[2];
        $retorno = $this->pedir($c, 'POST', $pagina, ['resultado' => 'recusado'])[2];

        $corpo = $this->pedir($c, 'GET', $retorno)[1];
        self::assertStringContainsString('não foi aprovado', $corpo);
        self::assertStringContainsString('Pagar R$ 80,00', $corpo);
    }

    public function testAvisoAssinadoRecebidoPorHttpConfirma(): void
    {
        $c = $this->subir([InscricoesModule::class, PagamentosModule::class]);
        $this->pedir($c, 'POST', '/inscricao/' . self::CODIGO . '/pagar');
        $referencia = (string) $c->get(PagamentoRepository::class)->emAbertoDaInscricao(1)?->referencia;
        $aviso = (new GatewaySimulado('segredo-de-teste'))->montarAviso($referencia, true, 8000);

        $resposta = $c->get(HttpKernel::class)->handle(new ServerRequest(
            'POST',
            '/pagamentos/aviso',
            ['X-Assinatura' => $aviso['cabecalhos']['x-assinatura']],
            $aviso['corpo'],
        ));

        self::assertSame(200, $resposta->getStatusCode());
        self::assertSame(
            SituacaoInscricao::Confirmada,
            $c->get(InscricaoRepository::class)->porId(1)?->situacao(),
        );
    }

    public function testAvisoSemAssinaturaERecusado(): void
    {
        $c = $this->subir([InscricoesModule::class, PagamentosModule::class]);

        self::assertSame(400, $this->pedir($c, 'POST', '/pagamentos/aviso')[0]);
    }

    public function testTelasDoPortalEDaGestaoExigemLogin(): void
    {
        $c = $this->subir([InscricoesModule::class, PagamentosModule::class]);

        self::assertSame(401, $this->pedir($c, 'POST', '/portal/inscricoes/1/pagar')[0]);
        self::assertSame(401, $this->pedir($c, 'GET', '/gestao/eventos/1/pagamentos')[0]);
    }

    public function testCancelarAInscricaoCancelaACobrancaEmAberto(): void
    {
        $c = $this->subir([InscricoesModule::class, PagamentosModule::class]);
        $this->pedir($c, 'POST', '/inscricao/' . self::CODIGO . '/pagar');
        self::assertNotNull($c->get(PagamentoRepository::class)->emAbertoDaInscricao(1));

        $c->get(EventDispatcher::class)->dispatch(new InscricaoCancelada(1, 1, 'Torneio'));

        self::assertNull($c->get(PagamentoRepository::class)->emAbertoDaInscricao(1));
    }

    public function testSimuladoNuncaFuncionaEmProducao(): void
    {
        $c = $this->subir([InscricoesModule::class, PagamentosModule::class], 'production');

        $comprovante = $this->pedir($c, 'GET', '/inscricao/' . self::CODIGO)[1];
        self::assertStringContainsString('Procure a secretaria', $comprovante);
        self::assertSame(409, $this->pedir($c, 'POST', '/inscricao/' . self::CODIGO . '/pagar')[0]);
        self::assertSame(404, $this->pedir($c, 'GET', '/pagamento-simulado/pag_abc')[0]);
        self::assertSame(400, $this->pedir($c, 'POST', '/pagamentos/aviso')[0]);
    }

    public function testInscricoesFuncionamComOModuloDesligado(): void
    {
        $c = $this->subir([InscricoesModule::class]);

        [$status, $corpo] = $this->pedir($c, 'GET', '/inscricao/' . self::CODIGO);
        self::assertSame(200, $status);
        self::assertStringContainsString('Procure a secretaria', $corpo);
        self::assertSame(404, $this->pedir($c, 'POST', '/inscricao/' . self::CODIGO . '/pagar')[0]);
    }
}
