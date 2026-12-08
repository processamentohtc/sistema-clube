<?php

declare(strict_types=1);

namespace Clube\Tests\Modules\Associados;

use Clube\Kernel\Http\HttpKernel;
use Clube\Modules\Associados\Domain\Associado;
use Clube\Modules\Associados\Domain\AssociadoRepository;
use Clube\Modules\Associados\Domain\Dependente;
use Clube\Modules\Associados\Domain\SituacaoAssociado;
use Clube\Shared\Cpf;
use Clube\Shared\Pagina;
use Clube\Tests\Arquitetura\SistemaCompletoTestCase;
use Nyholm\Psr7\ServerRequest;
use PHPUnit\Framework\Attributes\DataProvider;
use Psr\Container\ContainerInterface;

/**
 * Achar a pessoa pelo que ela diz no balcão ou ao telefone.
 */
final class BuscaDeAssociadosTest extends SistemaCompletoTestCase
{
    private ContainerInterface $c;
    private AssociadoRepository $associados;

    protected function setUp(): void
    {
        parent::setUp();
        $this->c = $this->subir(self::modulos());
        $this->associados = $this->c->get(AssociadoRepository::class);
        $this->agirComo($this->c, 'admin@clube.test');

        $ana = new Associado(
            id: null,
            nome: 'Ana Lúcia de Araújo',
            cpf: new Cpf('168.995.350-09'),
            email: 'ana.lucia@exemplo.com',
            telefone: '(17) 98888-1234',
            situacao: SituacaoAssociado::Suspenso,
        );
        $ana->adicionarDependente(new Dependente(null, 'Theo Araújo', 'Filho'));
        $this->associados->salvar($ana);
    }

    #[DataProvider('oQueAPessoaDiz')]
    public function testAchaPeloQueAPessoaDiz(string $termo): void
    {
        self::assertSame(['Ana Lúcia de Araújo'], $this->nomes($termo), $termo);
    }

    /**
     * @return iterable<array{string}>
     */
    public static function oQueAPessoaDiz(): iterable
    {
        yield 'sem acento' => ['ana lucia'];
        yield 'primeiro e último nome' => ['Ana Araujo'];
        yield 'CPF com pontos' => ['168.995.350-09'];
        yield 'CPF sem pontos' => ['16899535009'];
        yield 'telefone como se lê' => ['98888-1234'];
        yield 'telefone só com números' => ['17988881234'];
        yield 'e-mail' => ['ana.lucia@'];
        yield 'dependente' => ['theo'];
    }

    public function testEditarAtualizaABusca(): void
    {
        $this->enviar('/associados/1', ['nome' => 'Carlos Novaes', 'cpf' => '529.982.247-25']);

        self::assertSame(['Carlos Novaes'], $this->nomes('novaes'));
        self::assertSame([], $this->nomes('andrade'));
    }

    public function testExcluidoNaoAparece(): void
    {
        $this->enviar('/associados/2/excluir', ['justificativa' => 'Pediu para sair do clube.']);

        self::assertSame([], $this->nomes('ana'));
        self::assertSame([], $this->associados->porIds([2]));
    }

    public function testFiltraPorSituacaoEDivideEmPaginas(): void
    {
        $corpo = $this->abrir('/associados', ['situacao' => 'suspenso']);
        self::assertStringContainsString('Ana Lúcia de Araújo', $corpo);
        self::assertStringNotContainsString('Carlos Andrade', $corpo);

        foreach (range(1, Pagina::POR_PAGINA) as $i) {
            $nove = str_pad((string) $i, 9, '0', STR_PAD_LEFT);
            $this->associados->salvar(new Associado(id: null, nome: sprintf('Zeca %02d', $i), cpf: new Cpf($nove . self::digitos($nove))));
        }
        $corpo = $this->abrir('/associados');
        self::assertStringContainsString('Página 1 de 2', $corpo);
        self::assertStringNotContainsString('Zeca 20', $corpo);
        self::assertStringContainsString('Zeca 20', $this->abrir('/associados', ['pagina' => '2']));
        self::assertStringContainsString('busca=zeca', $this->abrir('/associados', ['busca' => 'zeca', 'situacao' => 'ativo']));
    }

    public function testDizQueDeuCertoUmaVezSo(): void
    {
        $this->enviar('/associados/1', ['nome' => 'Carlos Andrade', 'cpf' => '529.982.247-25']);

        self::assertStringNotContainsString('Alterações salvas.', $this->abrir('/gestao/eventos'), 'Outra aba não mostra nem apaga.');
        self::assertStringContainsString('Alterações salvas.', $this->abrir('/associados/1'));
        self::assertStringNotContainsString('Alterações salvas.', $this->abrir('/associados/1'));
    }

    /**
     * @return list<string>
     */
    private function nomes(string $termo): array
    {
        return array_map(static fn (Associado $a): string => $a->nome(), $this->associados->procurar($termo, null, 1)->itens);
    }

    private static function digitos(string $nove): string
    {
        foreach ([10, 11] as $peso) {
            $soma = 0;
            foreach (str_split($nove) as $i => $digito) {
                $soma += (int) $digito * ($peso - $i);
            }
            $nove .= (string) ((10 * $soma) % 11 % 10);
        }

        return substr($nove, 9);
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
