<?php

declare(strict_types=1);

namespace Clube\Tests\Modules\Inscricoes;

use Clube\Kernel\Audit\AuditConnection;
use Clube\Kernel\Audit\AuditSubscriber;
use Clube\Kernel\Database\Connection;
use Clube\Kernel\Events\EventDispatcher;
use Clube\Kernel\Http\HttpKernel;
use Clube\Modules\Eventos\Domain\Evento;
use Clube\Modules\Eventos\Domain\EventoRepository;
use Clube\Modules\Eventos\Domain\SituacaoEvento;
use Clube\Modules\Inscricoes\Domain\DadosConvidado;
use Clube\Modules\Inscricoes\Domain\Inscricao;
use Clube\Modules\Inscricoes\Domain\InscricaoRepository;
use Clube\Modules\Inscricoes\Domain\SituacaoInscricao;
use Clube\Modules\Pagamentos\Domain\PagamentoRepository;
use Clube\Modules\Pagamentos\Domain\SituacaoPagamento;
use Clube\Shared\Dinheiro;
use Clube\Tests\Arquitetura\SistemaCompletoTestCase;
use Nyholm\Psr7\ServerRequest;
use Psr\Container\ContainerInterface;

/**
 * O trabalho da secretaria com os inscritos. No banco do teste, a inscrição 1 é do convidado
 * Roberto Lima, aguarda R$ 80,00 e tem uma cobrança online em aberto.
 */
final class EquipeTest extends SistemaCompletoTestCase
{
    private const string MOTIVO = 'Pagou em dinheiro na secretaria.';

    private ContainerInterface $c;
    private InscricaoRepository $inscricoes;

    protected function setUp(): void
    {
        parent::setUp();
        $this->c = $this->subir(self::modulos());
        $this->c->get(AuditSubscriber::class)->subscribe($this->c->get(EventDispatcher::class));
        $this->inscricoes = $this->c->get(InscricaoRepository::class);
        $this->agirComo($this->c, 'admin@clube.test');
    }

    public function testInscreveQuemLigou(): void
    {
        self::assertStringContainsString('Inscrever associado', $this->abrir('/gestao/eventos/1/inscricoes'));
        self::assertStringNotContainsString('Carlos Andrade', $this->abrir('/gestao/eventos/1/inscrever'), 'Sem procurar, não mostra ninguém.');
        self::assertStringContainsString('Carlos Andrade', $this->abrir('/gestao/eventos/1/inscrever', ['busca' => 'carlos']));

        [$status, , $destino] = $this->enviar('/gestao/eventos/1/inscrever', ['associado_id' => '1']);
        self::assertSame(303, $status);
        self::assertStringContainsString('Inscrição feita.', $this->abrir($destino));
        self::assertStringContainsString('Inscrição de Carlos Andrade no evento', $this->ultimaFrase());

        // A ficha do associado mostra a inscrição, e ninguém entra duas vezes.
        self::assertStringContainsString('href="' . $destino . '"', $this->abrir('/associados/1'));
        self::assertStringContainsString('Carlos Andrade já tem inscrição', $this->enviar('/gestao/eventos/1/inscrever', ['associado_id' => '1'])[1]);
        self::assertStringContainsString('Escolha um associado', $this->enviar('/gestao/eventos/1/inscrever', ['associado_id' => '999'])[1]);
    }

    public function testVeOContatoDoConvidado(): void
    {
        $id = $this->convidado('Joana Prado', SituacaoInscricao::Confirmada, telefone: '(11) 98888-0000');

        $corpo = $this->abrir('/gestao/eventos/inscricao/' . $id);
        self::assertStringContainsString('href="tel:+5511988880000"', $corpo);
        self::assertStringContainsString('href="mailto:contato@exemplo.com"', $corpo);
    }

    public function testConfirmaQuemPagouNaSecretaria(): void
    {
        $endereco = '/gestao/eventos/inscricao/1/confirmar';
        self::assertStringNotContainsString('btn-danger', $this->abrir($endereco), 'Confirmar não desfaz nada: não é vermelho.');
        self::assertStringContainsString('btn-danger', $this->abrir('/gestao/eventos/inscricao/1/cancelar'));
        self::assertSame(200, $this->enviar($endereco, ['justificativa' => ' '])[0], 'Precisa dizer como foi acertado.');
        self::assertSame(SituacaoInscricao::Pendente, $this->inscricoes->porId(1)?->situacao());

        self::assertSame(303, $this->enviar($endereco, ['justificativa' => self::MOTIVO])[0]);
        $inscricao = $this->inscricoes->porId(1);
        self::assertSame(SituacaoInscricao::Confirmada, $inscricao?->situacao());
        self::assertNotNull($inscricao->confirmadaPelaEquipeEm());
        self::assertSame(
            ['Inscrição de Roberto Lima no evento "Torneio de Verão" foi confirmada pela equipe, sem pagamento online.', self::MOTIVO, 1],
            array_values($this->ultimo('descricao, justificativa, CASE WHEN sensivel = TRUE THEN 1 ELSE 0 END AS s')),
        );

        // A cobrança online em aberto é encerrada, e o valor aparece separado do recebido pelo site.
        self::assertNull($this->c->get(PagamentoRepository::class)->emAbertoDaInscricao(1));
        $pagamentos = $this->abrir('/gestao/eventos/1/pagamentos');
        self::assertStringContainsString('1, somando R$ 80,00', $pagamentos);
        self::assertStringContainsString('R$ 0,00', $pagamentos);
        self::assertStringContainsString('não está aguardando pagamento', $this->enviar($endereco, ['justificativa' => self::MOTIVO])[1]);
    }

    public function testQuemAcertouNaSecretariaEAindaPagouNoSiteApareceParaDevolucao(): void
    {
        $pagamentos = $this->c->get(PagamentoRepository::class);
        $referencia = (string) $pagamentos->emAbertoDaInscricao(1)?->referencia;
        $this->enviar('/gestao/eventos/inscricao/1/confirmar', ['justificativa' => self::MOTIVO]);
        self::assertStringNotContainsString('Avaliar devolução', $this->abrir('/gestao/eventos/1'));

        // A página do provedor já estava aberta no celular da pessoa.
        $pagamentos->marcarPago($referencia);
        self::assertSame(SituacaoPagamento::Pago, $pagamentos->porReferencia($referencia)?->situacao);
        self::assertStringContainsString('Avaliar devolução (1)', $this->abrir('/gestao/eventos/1'));
        self::assertStringContainsString('Roberto Lima', $this->abrir('/gestao/eventos/1/pagamentos', ['mostrar' => 'a_devolver']));
    }

    public function testSoChamaDaEsperaSeHouverVaga(): void
    {
        $this->vagas(1); // ocupada por Roberto
        $espera = $this->convidado('Joana Prado', SituacaoInscricao::ListaEspera);
        $endereco = '/gestao/eventos/inscricao/' . $espera;

        self::assertStringContainsString('Não há vaga livre', $this->enviar($endereco . '/chamar')[1]);
        self::assertSame(SituacaoInscricao::ListaEspera, $this->inscricoes->porId($espera)?->situacao());

        self::assertSame(303, $this->enviar('/gestao/eventos/inscricao/1/cancelar', ['justificativa' => 'Ligou desistindo do torneio.'])[0]);
        self::assertStringContainsString('Há gente na lista de espera', $this->abrir('/gestao/eventos/inscricao/1'));

        self::assertSame(303, $this->enviar($endereco . '/chamar')[0]);
        self::assertSame(SituacaoInscricao::Pendente, $this->inscricoes->porId($espera)?->situacao());
        self::assertStringContainsString('Joana Prado saiu da lista de espera', $this->ultimaFrase());
        self::assertStringContainsString('não está na lista de espera', $this->chamarComVaga($espera));
    }

    public function testCancelarExigeMotivoELiberaAVaga(): void
    {
        self::assertSame(200, $this->enviar('/gestao/eventos/inscricao/1/cancelar', [])[0]);
        self::assertSame(SituacaoInscricao::Pendente, $this->inscricoes->porId(1)?->situacao());

        $this->enviar('/gestao/eventos/inscricao/1/cancelar', ['justificativa' => 'Ligou desistindo do torneio.']);
        self::assertSame(SituacaoInscricao::Cancelada, $this->inscricoes->porId(1)->situacao());
        self::assertNull($this->c->get(PagamentoRepository::class)->emAbertoDaInscricao(1));

        $lista = $this->abrir('/gestao/eventos/1/inscricoes');
        self::assertStringContainsString('0 de 32 vagas ocupadas', $lista, 'Cancelada não ocupa vaga.');
        self::assertStringNotContainsString('Roberto Lima', $lista);
        self::assertStringContainsString('Roberto Lima', $this->abrir('/gestao/eventos/1/inscricoes', ['situacao' => 'cancelada']));
    }

    public function testListaProcuraFiltraEBaixa(): void
    {
        $this->convidado('Ângela Prado', SituacaoInscricao::Confirmada);
        $this->convidado('=HYPERLINK("http://exemplo")', SituacaoInscricao::ListaEspera);

        $lista = $this->abrir('/gestao/eventos/1/inscricoes');
        self::assertLessThan(strpos($lista, 'Roberto Lima'), strpos($lista, 'Ângela Prado'), 'Ordem alfabética, sem tropeçar no acento.');
        self::assertStringContainsString('Confirmada (1)', $lista);
        self::assertStringNotContainsString('Roberto', $this->abrir('/gestao/eventos/1/inscricoes', ['busca' => 'angela prado']));
        self::assertStringNotContainsString('Roberto', $this->abrir('/gestao/eventos/1/inscricoes', ['situacao' => 'confirmada']));

        $planilha = $this->abrir('/gestao/eventos/1/inscricoes/planilha');
        self::assertStringContainsString('"Ângela Prado";"Convidado";"Confirmada"', $planilha);
        self::assertStringContainsString('"\'=HYPERLINK', $planilha);
        self::assertStringContainsString('Planilha de inscritos', $this->ultimaFrase());
    }

    public function testVerNaoDaODireitoDeMexer(): void
    {
        $db = $this->c->get(Connection::class)->db();
        $permissao = $db->fetchOne("SELECT id FROM permissoes WHERE nome = 'inscricoes.editar'");
        $db->delete('permissao_papel', ['permissao_id' => $permissao]);
        $this->c->get(\Clube\Modules\Identidade\Domain\UsuarioRepository::class)->salvar(new \Clube\Modules\Identidade\Domain\Usuario(
            null,
            'Beto Só Olha',
            'beto@clube.test',
            papeis: [(int) $db->fetchOne("SELECT id FROM papeis WHERE nome = 'Secretaria'")],
        ));
        $this->agirComo($this->c, 'beto@clube.test');

        $ficha = $this->abrir('/gestao/eventos/inscricao/1');
        self::assertStringContainsString('Roberto Lima', $ficha);
        self::assertStringNotContainsString('/inscricao/1/confirmar', $ficha);
        foreach (['inscricao/1/confirmar', 'inscricao/1/chamar', 'inscricao/1/cancelar', '1/inscrever'] as $acao) {
            self::assertSame(403, $this->enviar('/gestao/eventos/' . $acao, ['justificativa' => self::MOTIVO, 'associado_id' => '1'])[0], $acao);
        }
        self::assertSame(SituacaoInscricao::Pendente, $this->inscricoes->porId(1)?->situacao());
    }

    private function chamarComVaga(int $id): string
    {
        $this->vagas(50);

        return $this->enviar('/gestao/eventos/inscricao/' . $id . '/chamar')[1];
    }

    private function convidado(string $nome, SituacaoInscricao $situacao, ?string $telefone = null): int
    {
        return $this->inscricoes->salvar(new Inscricao(
            id: null,
            eventoId: 1,
            associadoId: null,
            valor: new Dinheiro(8000),
            situacao: $situacao,
            convidado: new DadosConvidado($nome, 'contato@exemplo.com', $telefone),
            codigo: 'ins_' . bin2hex(random_bytes(16)),
        ));
    }

    private function vagas(int $vagas): void
    {
        $this->c->get(EventoRepository::class)->salvar(new Evento(
            id: 1,
            titulo: 'Torneio de Verão',
            inicioEm: new \DateTimeImmutable('+60 days'),
            taxaAssociado: new Dinheiro(5000),
            taxaConvidado: new Dinheiro(8000),
            vagas: $vagas,
            situacao: SituacaoEvento::Publicado,
        ));
    }

    private function ultimaFrase(): string
    {
        return (string) $this->ultimo('descricao')['descricao'];
    }

    /**
     * @return array<string,mixed>
     */
    private function ultimo(string $colunas): array
    {
        $linha = $this->c->get(AuditConnection::class)->db()
            ->fetchAssociative("SELECT {$colunas} FROM registros_auditoria WHERE tipo = 'dominio' ORDER BY id DESC LIMIT 1");
        self::assertIsArray($linha);

        return $linha;
    }

    /**
     * @param array<string,string> $filtro
     */
    private function abrir(string $endereco, array $filtro = []): string
    {
        return (string) $this->c->get(HttpKernel::class)->handle((new ServerRequest('GET', $endereco))->withQueryParams($filtro))->getBody();
    }

    /**
     * @param array<string,mixed> $campos
     * @return array{int, string, string} status, corpo e destino
     */
    private function enviar(string $endereco, array $campos = []): array
    {
        $resposta = $this->c->get(HttpKernel::class)->handle(
            (new ServerRequest('POST', $endereco, ['Sec-Fetch-Site' => 'same-origin']))->withParsedBody($campos)
        );

        return [$resposta->getStatusCode(), (string) $resposta->getBody(), $resposta->getHeaderLine('Location')];
    }
}
