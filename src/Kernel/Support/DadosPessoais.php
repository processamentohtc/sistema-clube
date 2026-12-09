<?php

declare(strict_types=1);

namespace Clube\Kernel\Support;

/**
 * Tudo o que o sistema guarda sobre um associado, para a cópia a que ele tem direito (LGPD). O
 * cadastro é do módulo Associados; cada outro módulo que guarda algo acrescenta a sua parte em
 * register().
 */
final class DadosPessoais
{
    /** @var array<string, \Closure(int): ?array<array-key,mixed>> */
    private array $fontes = [];

    /**
     * @param string $parte nome na cópia, como "inscricoes"
     * @param \Closure(int): ?array<array-key,mixed> $fonte recebe o id do associado; nulo se não há nada
     */
    public function registrar(string $parte, \Closure $fonte): void
    {
        $this->fontes[$parte] = $fonte;
    }

    /**
     * @return array<string, array<array-key,mixed>>
     */
    public function de(int $associadoId): array
    {
        return array_filter(
            array_map(static fn (\Closure $fonte): ?array => $fonte($associadoId), $this->fontes),
            static fn (?array $parte): bool => $parte !== null && $parte !== [],
        );
    }
}
