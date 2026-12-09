<?php

declare(strict_types=1);

namespace Clube\Tests\Modules\Legado;

use Clube\Kernel\Integracao\Vinculos;
use Clube\Kernel\Support\Relogio;
use Clube\Modules\Legado\Infrastructure\BancoSimulado;
use Clube\Modules\Legado\Infrastructure\TradutorDoLegado;
use Clube\Modules\Mensalidades\Domain\RespostaDaFonte;
use Clube\Modules\Mensalidades\Domain\SituacaoDasMensalidades;
use Clube\Shared\Cpf;
use Clube\Tests\BancoDeTeste;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * De quem é cada linha e o que ela diz. Errar aqui é mostrar a dívida de outra pessoa.
 */
final class TradutorDoLegadoTest extends TestCase
{
    private const string CARLOS = '52998224725';
    private const string ANA = '16899535009';

    private string $arquivo;
    private BancoSimulado $banco;
    private Vinculos $vinculos;

    protected function setUp(): void
    {
        $this->arquivo = sys_get_temp_dir() . '/clube-simulador-' . bin2hex(random_bytes(4)) . '.json';
        $this->banco = new BancoSimulado($this->arquivo);
        $this->vinculos = new Vinculos(BancoDeTeste::conexao(), new Relogio());
    }

    protected function tearDown(): void
    {
        @unlink($this->arquivo);
    }

    public function testTraduzEGuardaOVinculo(): void
    {
        $resposta = $this->consultar([1 => self::CARLOS, 2 => self::ANA, 3 => '11144477735', 4 => '01234567890']);

        self::assertSame(SituacaoDasMensalidades::EmDia, $resposta->situacoes[1]->situacao);
        self::assertSame(SituacaoDasMensalidades::EmAtraso, $resposta->situacoes[2]->situacao);
        self::assertSame('2026-11-05', $resposta->situacoes[2]->emAbertoDesde?->format('Y-m-d'));
        self::assertSame(SituacaoDasMensalidades::NaoEncontrado, $resposta->situacoes[3]->situacao);
        self::assertSame(SituacaoDasMensalidades::EmDia, $resposta->situacoes[4]->situacao, 'CPF guardado como número, sem o zero da frente.');
        self::assertSame([], $resposta->problemas);
        self::assertSame([1 => '000457', 2 => '001208', 4 => '000031'], $this->vinculos->externos('legado', 'associado', [1, 2, 3, 4]));
    }

    public function testCpfTrocadoLaNaoMostraADividaDeOutro(): void
    {
        $this->consultar([1 => self::CARLOS]);
        $this->banco->trocar(self::CARLOS, ['CPF' => '39053344705', 'SITUACAO' => 'A']); // o código agora é de outra pessoa

        $resposta = $this->consultar([1 => self::CARLOS]);
        self::assertSame([], $resposta->situacoes);
        self::assertSame(['O código 000457 tem um CPF diferente do associado nº 1.'], $resposta->problemas);
    }

    public function testRecadastradoComOutroCodigoEReconhecido(): void
    {
        $this->consultar([1 => self::CARLOS]);
        $this->banco->trocar(self::CARLOS, ['CODIGO' => '007777']);

        self::assertSame(SituacaoDasMensalidades::EmDia, $this->consultar([1 => self::CARLOS])->situacoes[1]->situacao);
        self::assertSame([1 => '007777'], $this->vinculos->externos('legado', 'associado', [1]));
    }

    public function testDoisCadastrosComOMesmoCpfNaoSaoAdivinhados(): void
    {
        $this->banco->trocar('39053344705', ['CODIGO' => '000500']);
        $this->banco->trocar('39053344705', ['CPF' => self::CARLOS]);
        $resposta = $this->consultar([1 => self::CARLOS]);

        self::assertSame([], $resposta->situacoes);
        self::assertStringContainsString('mais de um cadastro', $resposta->problemas[0]);
    }

    public function testCodigoDeOutroAssociadoNaoTrocaDeDono(): void
    {
        $this->vinculos->ligar('legado', 'associado', '000457', 99);
        $resposta = $this->consultar([1 => self::CARLOS]);

        self::assertSame([], $resposta->situacoes);
        self::assertStringContainsString('já é de outro associado', $resposta->problemas[0]);
    }

    /**
     * @param array<string,mixed> $colunas
     */
    #[DataProvider('lixo')]
    public function testLinhaIlegivelViraProblemaENuncaSituacao(array $colunas): void
    {
        $this->banco->trocar(self::CARLOS, $colunas);
        $resposta = $this->consultar([1 => self::CARLOS]);

        self::assertSame([], $resposta->situacoes);
        self::assertCount(1, $resposta->problemas);
        self::assertStringNotContainsString(self::CARLOS, $resposta->problemas[0], 'Sem CPF na mensagem.');
    }

    /**
     * @return iterable<string, array{array<string,mixed>}>
     */
    public static function lixo(): iterable
    {
        yield 'situação nova que ninguém explicou' => [['SITUACAO' => 'X']];
        yield 'situação vazia' => [['SITUACAO' => ' ']];
        yield 'situação nula' => [['SITUACAO' => null]];
        yield 'data que não existe' => [['ABERTO_DESDE' => '2026-02-31']];
        yield 'data de sistema antigo' => [['ABERTO_DESDE' => '1899-12-30']];
        yield 'sem código' => [['CODIGO' => '   ']];
        yield 'lista no lugar do código' => [['CODIGO' => ['a']]];
    }

    /**
     * @param array<int,string> $cpfs
     */
    private function consultar(array $cpfs): RespostaDaFonte
    {
        return (new TradutorDoLegado($this->banco, $this->vinculos))->consultar(array_map(static fn (string $cpf): Cpf => new Cpf($cpf), $cpfs));
    }
}
