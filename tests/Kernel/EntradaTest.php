<?php

declare(strict_types=1);

namespace Clube\Tests\Kernel;

use Clube\Kernel\Entrada\Aceito;
use Clube\Kernel\Entrada\Entrada;
use Clube\Kernel\Entrada\EntradaInvalida;
use Clube\Kernel\Entrada\Leitor;
use Clube\Kernel\Entrada\Texto;
use Clube\Shared\Cpf;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class EntradaTest extends TestCase
{
    public function testConteudoLegitimoNaoEAlterado(): void
    {
        $lido = Entrada::de([
            'nome' => "Joana D'Ávila",
            'titulo' => 'Aula <iniciantes> & "avançados" 5 > 3',
            'texto' => "Um\r\n\r\nDois\t✓",
        ])->ler(static fn (Leitor $l): array => [
            $l->texto('nome', 'Nome'),
            $l->texto('titulo', 'Título'),
            $l->textoLongoOpcional('texto', 'Texto'),
        ]);

        self::assertSame(["Joana D'Ávila", 'Aula <iniciantes> & "avançados" 5 > 3', "Um\n\nDois\t✓"], $lido);
    }

    public function testSegredoNaoEAlteradoNemDevolvido(): void
    {
        $senha = "  <b>e\u{0301}\u{200B} senha\t ";
        $entrada = Entrada::de(['senha' => $senha]);

        self::assertSame($senha, $entrada->ler(static fn (Leitor $l): string => $l->segredo('senha', 'Senha')));
        self::assertSame([], $entrada->valores());
    }

    public function testJuntaOsErrosDeTodosOsCampos(): void
    {
        $entrada = Entrada::de(['cpf' => '111', 'vagas' => 'muitas', 'dono' => ['x'], 'extra' => 'ignorado']);

        try {
            $entrada->ler(static fn (Leitor $l): array => [
                $l->texto('nome', 'Nome'),
                $l->texto('cpf', 'CPF', 20, new Aceito(static fn (string $v): Cpf => new Cpf($v))),
                $l->inteiroOpcional('vagas', 'Vagas', 0, 100),
                $l->textoOpcional('dono', 'Dono'),
            ]);
            self::fail('Deveria recusar.');
        } catch (EntradaInvalida $e) {
            self::assertSame(['nome', 'cpf', 'vagas', 'dono'], array_keys($e->erros));
            self::assertSame('Confira o CPF: os números não conferem.', $e->erros['cpf']);
            // O formulário volta com o que foi digitado, sem campos não declarados.
            self::assertSame(['nome' => '', 'cpf' => '111', 'vagas' => 'muitas', 'dono' => ''], $entrada->valores());
        }
    }

    public function testTamanhoContaLetrasENaoBytes(): void
    {
        $ler = static fn (string $v): string => Entrada::de(['c' => $v])
            ->ler(static fn (Leitor $l): string => $l->texto('c', 'Campo', 5));

        self::assertSame('ÁÉÍÓÚ', $ler('ÁÉÍÓÚ'));
        $this->expectException(EntradaInvalida::class);
        $ler('ÁÉÍÓÚÇ');
    }

    #[DataProvider('inteiros')]
    public function testInteiro(string $texto, ?int $esperado, bool $aceito): void
    {
        $entrada = Entrada::de(['n' => $texto]);
        if (!$aceito) {
            $this->expectException(EntradaInvalida::class);
        }

        self::assertSame($esperado, $entrada->ler(static fn (Leitor $l): ?int => $l->inteiroOpcional('n', 'N', 0, 100)));
    }

    /**
     * @return iterable<array{string, ?int, bool}>
     */
    public static function inteiros(): iterable
    {
        yield ['', null, true];
        yield [' 42 ', 42, true];
        yield ['0', 0, true];
        yield ['-1', null, false];
        yield ['101', null, false];
        yield ['4.5', null, false];
        yield ['1e1', null, false];
        yield ['0x1A', null, false];
        yield ['42abc', null, false];
    }

    public function testOpcaoSoAceitaOQueFoiOferecido(): void
    {
        $ler = static fn (array $dados): string => Entrada::de($dados)
            ->ler(static fn (Leitor $l): string => $l->opcao('s', 'Situação', ['a', 'b'], 'a'));

        self::assertSame('b', $ler(['s' => 'b']));
        self::assertSame('a', $ler([]));
        $this->expectException(EntradaInvalida::class);
        $ler(['s' => 'c']);
    }

    public function testLinhasRepetidas(): void
    {
        $ler = static fn (array $dados): array => Entrada::de($dados)->ler(
            static fn (Leitor $l): array => $l->linhas('deps', 'Dependentes', ['nome' => 'n', 'laco' => 'p'], 3)
        );

        self::assertSame(
            [['nome' => 'Ana', 'laco' => 'Filha'], ['nome' => 'Beto', 'laco' => '']],
            $ler(['n' => [' Ana ', '', 'Beto'], 'p' => ['Filha', 'Órfã de nome']]),
        );
        self::assertSame([], $ler([]));

        foreach ([['n' => 'texto'], ['n' => ['a', 'b', 'c', 'd']], ['n' => [['a']]], ['n' => ['a'], 'p' => 'texto']] as $ruim) {
            try {
                $ler($ruim);
                self::fail('Deveria recusar: ' . json_encode($ruim));
            } catch (EntradaInvalida $e) {
                self::assertSame(['deps'], array_keys($e->erros));
            }
        }
    }

    public function testTextoNormalizado(): void
    {
        self::assertSame('José da Silva', Texto::linha(" Jose\u{0301}\u{00A0} da\r\n\tSilva\0 "));
        self::assertSame('oãoJ', Texto::linha("\u{202E}oãoJ\u{202C}"));
        self::assertSame("a\nb", Texto::paragrafos("a\r\nb\0\r\n"));
        self::assertNull(Texto::linha("\xff"));
        self::assertNull(Texto::paragrafos("\xff"));
    }

    public function testTextoParaRegistroNuncaFalhaESempreCabe(): void
    {
        self::assertSame('a?b', Texto::paraRegistro("a\xffb", 10));
        self::assertSame(10, mb_strlen(Texto::paraRegistro(str_repeat('Á', 5000), 10)));
        self::assertSame('linha falsa', Texto::paraRegistro("linha\nfalsa", 50));
    }
}
