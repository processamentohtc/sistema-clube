<?php

declare(strict_types=1);

namespace Clube\Tests\Modules\Identidade;

use Clube\Kernel\Auth\MeioDeAutenticacao;
use Clube\Kernel\Auth\ResultadoDaVerificacao;
use Clube\Kernel\Auth\TentativaDeAcesso;
use Clube\Kernel\Database\Connection;
use Clube\Modules\Identidade\Infrastructure\SqlContas;
use Clube\Modules\Identidade\Infrastructure\SqlCredenciais;
use Clube\Tests\BancoDeTeste;
use PHPUnit\Framework\TestCase;

/**
 * O que se exige de TODO meio de autenticação (ADR 0008). Ao criar um meio, estenda
 * esta classe e diga só como se cadastra e como se prova.
 */
abstract class ContratoDoMeioTestCase extends TestCase
{
    protected SqlContas $contas;
    protected SqlCredenciais $credenciais;
    private MeioDeAutenticacao $meio;
    private int $ana;
    private int $beto;

    abstract protected function criarMeio(): MeioDeAutenticacao;

    /**
     * Cadastra uma credencial DIFERENTE para cada pessoa.
     */
    abstract protected function cadastrar(int $usuarioId): void;

    /**
     * Campos que esta pessoa enviaria na etapa.
     *
     * @param ResultadoDaVerificacao|null $etapa resposta anterior do meio; nulo na primeira etapa
     * @return array<string,string>
     */
    abstract protected function prova(int $usuarioId, ?ResultadoDaVerificacao $etapa): array;

    protected function setUp(): void
    {
        $conexao = BancoDeTeste::conexao();
        $this->contas = new SqlContas($conexao);
        $this->credenciais = new SqlCredenciais($conexao);
        $this->ana = $this->criarConta($conexao, 'ana@clube.test');
        $this->beto = $this->criarConta($conexao, 'beto@clube.test');
        $this->meio = $this->criarMeio();
        $this->cadastrar($this->ana);
        $this->cadastrar($this->beto);
    }

    public function testReconheceOProprioDono(): void
    {
        if ($this->meio->identificaSozinho()) {
            self::assertSame($this->ana, $this->percorrer($this->ana, null)->usuarioId);
        }

        $resultado = $this->percorrer($this->ana, $this->ana);
        self::assertTrue($resultado->identificada);
        self::assertSame($this->ana, $resultado->usuarioId);
    }

    /**
     * Com a pessoa já indicada, a prova de outra não serve, mesmo sendo válida.
     */
    public function testAProvaDeOutraPessoaNaoServe(): void
    {
        $resultado = $this->percorrer($this->beto, $this->ana);

        self::assertFalse($resultado->identificada && $resultado->usuarioId === $this->ana);
    }

    public function testSemCredencialOuComElaRevogadaRecusa(): void
    {
        self::assertTrue($this->meio->disponivelPara($this->ana));
        $this->credenciais->revogar($this->ana, $this->meio->nome());

        self::assertFalse($this->meio->disponivelPara($this->ana));
        self::assertFalse($this->percorrer($this->ana, $this->ana)->identificada);
        self::assertFalse($this->meio->disponivelPara(999_999));
    }

    public function testNomeServeParaGuardarERotuloParaMostrar(): void
    {
        self::assertMatchesRegularExpression('/^[a-z][a-z0-9_]{1,29}$/', $this->meio->nome());
        self::assertNotSame('', $this->meio->rotulo());
    }

    private function percorrer(int $quemProva, ?int $indicada): ResultadoDaVerificacao
    {
        $etapa = null;
        for ($i = 0; $i < 5; $i++) {
            $etapa = $this->meio->verificar(new TentativaDeAcesso(
                $this->prova($quemProva, $etapa),
                $indicada,
                $etapa->estado ?? [],
            ));
            if (!$etapa->continua) {
                return $etapa;
            }
        }

        self::fail('O meio pede etapas sem fim.');
    }

    private function criarConta(Connection $conexao, string $email): int
    {
        $conexao->db()->insert('usuarios', ['nome' => $email, 'email' => $email, 'criado_em' => '2026-12-08 12:00:00']);

        return (int) $conexao->db()->lastInsertId();
    }
}
