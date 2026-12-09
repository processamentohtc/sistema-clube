<?php

declare(strict_types=1);

namespace Clube\Tests\Modules\Legado;

use Clube\Modules\Legado\Domain\BancoDoLegado;
use Clube\Modules\Legado\Infrastructure\LinhaDoLegado;
use Clube\Modules\Mensalidades\Domain\FonteForaDoAr;
use Clube\Modules\Mensalidades\Domain\SituacaoDasMensalidades;
use PHPUnit\Framework\TestCase;

/**
 * O que se exige de TODO caminho até o sistema em Delphi (ADR 0009). Ao criar a conexão real,
 * estenda esta classe sobre uma cópia do banco com estes dois cadastros fictícios:
 * código 000457, CPF 529.982.247-25, em dia; código 001208, CPF 168.995.350-09, em atraso desde 05/11/2026.
 */
abstract class ContratoDoBancoTestCase extends TestCase
{
    abstract protected function banco(): BancoDoLegado;

    abstract protected function foraDoAr(): BancoDoLegado;

    public function testAchaPeloCodigoEPeloCpf(): void
    {
        self::assertSame(['000457 52998224725'], $this->quem($this->banco()->porCodigos(['000457', '999999'])));
        self::assertSame(
            ['000457 52998224725', '001208 16899535009'],
            $this->quem($this->banco()->porCpfs(['52998224725', '16899535009', '11144477735'])),
        );
    }

    public function testDizASituacao(): void
    {
        $linha = LinhaDoLegado::ler($this->banco()->porCodigos(['001208'])[0] ?? []);

        self::assertSame(SituacaoDasMensalidades::EmAtraso, $linha?->informada?->situacao);
        self::assertSame('2026-11-05', $linha->informada->emAbertoDesde?->format('Y-m-d'));
    }

    public function testNadaProcuradoNadaAchado(): void
    {
        self::assertSame([], $this->banco()->porCodigos([]));
        self::assertSame([], $this->banco()->porCpfs([]));
    }

    public function testForaDoArAvisaDoJeitoCombinado(): void
    {
        $this->expectException(FonteForaDoAr::class);
        $this->foraDoAr()->porCpfs(['52998224725']);
    }

    /**
     * @param list<array<string,mixed>> $linhas
     * @return list<string>
     */
    private function quem(array $linhas): array
    {
        $quem = array_map(static function (array $bruta): string {
            $linha = LinhaDoLegado::ler($bruta);

            return $linha === null ? 'ilegível' : $linha->codigo . ' ' . $linha->cpf;
        }, $linhas);
        sort($quem);

        return $quem;
    }
}
