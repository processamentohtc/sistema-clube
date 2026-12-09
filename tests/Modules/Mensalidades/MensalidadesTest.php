<?php

declare(strict_types=1);

namespace Clube\Tests\Modules\Mensalidades;

use Clube\Kernel\Audit\AuditConnection;
use Clube\Kernel\Audit\AuditSubscriber;
use Clube\Kernel\Config\Config;
use Clube\Kernel\Container\ContainerFactory;
use Clube\Kernel\Database\Connection;
use Clube\Kernel\Events\EventDispatcher;
use Clube\Kernel\Http\HttpKernel;
use Clube\Kernel\Http\RouteCollector;
use Clube\Kernel\Integracao\Vinculos;
use Clube\Kernel\Module\ModuleManager;
use Clube\Kernel\Tarefas\Fila;
use Clube\Kernel\Tarefas\RegistroDeTarefas;
use Clube\Kernel\Tarefas\Trabalhador;
use Clube\Modules\Legado\Infrastructure\BancoSimulado;
use Clube\Modules\Mensalidades\Domain\MensalidadesRepository;
use Clube\Modules\Mensalidades\Domain\SituacaoConferida;
use Clube\Modules\Mensalidades\Domain\SituacaoDasMensalidades;
use Clube\Modules\Mensalidades\MensalidadesModule;
use Clube\Tests\Arquitetura\SistemaCompletoTestCase;
use Clube\Tests\BancoDeTeste;
use Clube\Tests\RelogioDeTeste;
use Nyholm\Psr7\ServerRequest;
use Psr\Container\ContainerInterface;

/**
 * O que a E6 promete: o portal mostra a situação; com o outro sistema fora do ar, mostra a última
 * conhecida; na volta, atualiza-se sozinho.
 */
final class MensalidadesTest extends SistemaCompletoTestCase
{
    private const string CARLOS = '52998224725';

    private ContainerInterface $c;
    private RelogioDeTeste $relogio;
    private BancoSimulado $simulador;

    protected function setUp(): void
    {
        parent::setUp();
        $this->relogio = new RelogioDeTeste((new \DateTimeImmutable('now', new \DateTimeZone('UTC')))->format('Y-m-d H:i:s'));
        $this->c = $this->subir(self::modulos(), $this->relogio);
        $this->c->get(AuditSubscriber::class)->subscribe($this->c->get(EventDispatcher::class));
        $this->simulador = new BancoSimulado(self::arquivoDoSimulador());
        $this->c->get(Trabalhador::class)->rodar();
    }

    public function testPortalMostraASituacao(): void
    {
        $this->agirComo($this->c, 'carlos@clube.test');

        self::assertStringContainsString('Em dia', $this->abrir('/portal'));
        self::assertStringContainsString('Suas mensalidades estão em dia', $this->abrir('/portal/mensalidades'));
    }

    public function testForaDoArMostraAUltimaConhecidaESeAtualizaSozinhoNaVolta(): void
    {
        $this->simulador->trocar(self::CARLOS, ['SITUACAO' => 'A', 'ABERTO_DESDE' => '2026-11-05']);
        $this->simulador->porNoAr(false);
        $this->relogio->avancar(3600);
        $this->rodarPor(26 * 60); // mais de um dia fora do ar

        $this->agirComo($this->c, 'carlos@clube.test');
        $portal = $this->abrir('/portal/mensalidades');
        self::assertStringContainsString('Suas mensalidades estão em dia', $portal);
        self::assertStringContainsString('Não conseguimos atualizá-la desde então', $portal);

        $this->simulador->porNoAr(true);
        $this->rodarPor(61); // sem ninguém mexer em nada
        $portal = $this->abrir('/portal/mensalidades');
        self::assertStringContainsString('Consta mensalidade em aberto desde', $portal);
        self::assertStringNotContainsString('Não conseguimos atualizá-la', $portal);
        self::assertStringContainsString('Consta mensalidade em aberto', $this->abrir('/portal'));
        self::assertSame(0, $this->c->get(Fila::class)->contarParadas() - 1, 'Só a do preparo dos testes.');

        $frases = $this->c->get(AuditConnection::class)->db()->fetchAllAssociative("SELECT descricao, usuario, mudancas FROM registros_auditoria WHERE tipo = 'dominio'");
        self::assertCount(1, $frases, 'Conferir e achar o mesmo não vai para a trilha.');
        self::assertSame('Situação das mensalidades de Carlos Andrade mudou no sistema financeiro.', $frases[0]['descricao']);
        self::assertStringContainsString('Em aberto', (string) $frases[0]['mudancas']);
    }

    public function testEquipeConfereNaHora(): void
    {
        $this->agirComo($this->c, 'admin@clube.test');
        self::assertStringContainsString('Informação do sistema financeiro', $this->abrir('/associados/1'));

        $this->simulador->trocar(self::CARLOS, ['SITUACAO' => 'A', 'ABERTO_DESDE' => null]);
        $this->conferir();
        $ficha = $this->abrir('/associados/1');
        self::assertStringContainsString('Mensalidades conferidas agora.', $ficha);
        self::assertStringContainsString('Em aberto', $ficha);

        $this->simulador->porNoAr(false);
        $this->conferir();
        $ficha = $this->abrir('/associados/1');
        self::assertStringContainsString('O sistema de mensalidades não respondeu', $ficha);
        self::assertStringContainsString('Em aberto', $ficha, 'A última conhecida continua na tela.');
    }

    public function testDadoQueNinguemEntendeChamaUmaPessoaSemTravarOsOutros(): void
    {
        $this->simulador->trocar(self::CARLOS, ['SITUACAO' => 'X']);
        $this->relogio->avancar(3600);
        $this->c->get(Trabalhador::class)->rodar();

        $this->agirComo($this->c, 'admin@clube.test');
        self::assertStringContainsString('precisam de você', $this->abrir('/associados'));
        self::assertStringContainsString('O cadastro de código 000457', $this->abrir('/gestao/tarefas'));
        self::assertSame(SituacaoDasMensalidades::EmDia, $this->copia()?->situacao, 'A cópia boa não é trocada por uma dúvida.');
    }

    public function testRespostaAtrasadaNaoDesfazANova(): void
    {
        $copias = $this->c->get(MensalidadesRepository::class);
        $agora = $this->relogio->now();

        self::assertTrue($copias->guardar(new SituacaoConferida(1, SituacaoDasMensalidades::EmAtraso, $agora->modify('+1 hour'))));
        self::assertFalse($copias->guardar(new SituacaoConferida(1, SituacaoDasMensalidades::EmDia, $agora)));
        self::assertSame(SituacaoDasMensalidades::EmAtraso, $this->copia()?->situacao);
    }

    public function testExcluirOAssociadoApagaACopiaEOVinculo(): void
    {
        $this->agirComo($this->c, 'admin@clube.test');
        self::assertNotSame([], $this->c->get(Vinculos::class)->externos('legado', 'associado', [1]));

        $this->enviar('/associados/1/excluir', ['justificativa' => 'Pediu para sair do clube.']);
        self::assertNull($this->copia());
        self::assertSame([], $this->c->get(Vinculos::class)->externos('legado', 'associado', [1]));
    }

    public function testQuemNaoPodeVerNaoVe(): void
    {
        $db = $this->c->get(Connection::class)->db();
        $db->delete('permissao_papel', ['permissao_id' => $db->fetchOne("SELECT id FROM permissoes WHERE nome = 'mensalidades.ver'")]);
        $this->c->get(\Clube\Modules\Identidade\Domain\UsuarioRepository::class)->salvar(new \Clube\Modules\Identidade\Domain\Usuario(
            null,
            'Beto Portaria',
            'beto@clube.test',
            papeis: [(int) $db->fetchOne("SELECT id FROM papeis WHERE nome = 'Secretaria'")],
        ));
        $this->agirComo($this->c, 'beto@clube.test');

        $ficha = $this->abrir('/associados/1');
        self::assertStringContainsString('Carlos Andrade', $ficha);
        self::assertStringNotContainsString('Mensalidades', $ficha);
        self::assertSame(403, $this->enviar('/gestao/associados/1/mensalidades'));
    }

    /**
     * Em produção, hoje: nada sobre mensalidades aparece, nem com o simulador pedido por engano.
     */
    public function testSemFonteOModuloNaoAparece(): void
    {
        foreach ([['testing', 'nenhuma'], ['production', 'simulada'], ['testing', 'inventada']] as [$ambiente, $fonte]) {
            $c = ContainerFactory::create(new Config([
                'app' => ['name' => 'Clube', 'env' => $ambiente, 'debug' => false],
                'database' => BancoDeTeste::vazio(),
                'legado' => ['fonte' => $fonte, 'arquivo_do_simulador' => self::arquivoDoSimulador()],
            ], dirname(__DIR__, 3)));
            $c->get(ModuleManager::class)->register(MensalidadesModule::class);

            self::assertSame([], $c->get(RouteCollector::class)->all(), "{$ambiente}, {$fonte}");
            self::assertSame([], $c->get(RegistroDeTarefas::class)->rotinas(), "{$ambiente}, {$fonte}");
        }
    }

    /**
     * Como o agendador do servidor faria, de dez em dez minutos.
     */
    private function rodarPor(int $minutos): void
    {
        for ($i = 0; $i < $minutos; $i += 10) {
            $this->relogio->avancar(600);
            $this->c->get(Trabalhador::class)->rodar();
        }
    }

    private function copia(): ?SituacaoConferida
    {
        return $this->c->get(MensalidadesRepository::class)->de(1);
    }

    private function conferir(): void
    {
        $this->relogio->avancar(60);
        self::assertSame(303, $this->enviar('/gestao/associados/1/mensalidades'));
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
