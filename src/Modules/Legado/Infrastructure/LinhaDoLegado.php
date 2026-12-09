<?php

declare(strict_types=1);

namespace Clube\Modules\Legado\Infrastructure;

use Clube\Kernel\Entrada\Aceito;
use Clube\Kernel\Entrada\Entrada;
use Clube\Kernel\Entrada\EntradaInvalida;
use Clube\Kernel\Entrada\Leitor;
use Clube\Modules\Mensalidades\Domain\SituacaoDasMensalidades;
use Clube\Modules\Mensalidades\Domain\SituacaoInformada;
use Clube\Shared\Cpf;

/**
 * Uma linha do sistema em Delphi, já conferida. O que vem de lá é entrada hostil (ADR 0006).
 */
final readonly class LinhaDoLegado
{
    private const array SITUACOES = [
        'D' => SituacaoDasMensalidades::EmDia,
        'A' => SituacaoDasMensalidades::EmAtraso,
    ];

    /**
     * @param SituacaoInformada|null $informada nula se sabemos de quem é a linha, mas não o que ela diz
     */
    private function __construct(
        public string $codigo,
        public string $cpf,
        public ?SituacaoInformada $informada,
    ) {
    }

    /**
     * @param array<string,mixed> $bruta
     * @return self|null nulo se nem dá para saber de quem é
     */
    public static function ler(array $bruta): ?self
    {
        try {
            [$codigo, $cpf] = Entrada::de($bruta)->ler(static fn (Leitor $l): array => [
                $l->texto('CODIGO', 'Código', 100),
                // Guardado como número, o CPF perde os zeros da esquerda.
                new Cpf(str_pad((string) preg_replace('/\D/', '', $l->texto('CPF', 'CPF', 20)), 11, '0', STR_PAD_LEFT)),
            ]);
        } catch (EntradaInvalida | \InvalidArgumentException) {
            return null;
        }

        return new self($codigo, $cpf->valor(), self::informada($bruta));
    }

    /**
     * @param array<string,mixed> $bruta
     */
    private static function informada(array $bruta): ?SituacaoInformada
    {
        try {
            return Entrada::de($bruta)->ler(static fn (Leitor $l): SituacaoInformada => new SituacaoInformada(
                self::SITUACOES[$l->texto('SITUACAO', 'Situação', 10, new Aceito(
                    static fn (string $v): SituacaoDasMensalidades => self::SITUACOES[$v] ?? throw new \InvalidArgumentException('Situação desconhecida.')
                ))] ?? SituacaoDasMensalidades::NaoEncontrado, // nunca chega a valer: a leitura já foi recusada
                $l->diaOpcional('ABERTO_DESDE', 'Em aberto desde'),
            ));
        } catch (EntradaInvalida) {
            return null;
        }
    }
}
