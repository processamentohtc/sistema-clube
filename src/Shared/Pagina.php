<?php

declare(strict_types=1);

namespace Clube\Shared;

/**
 * Um pedaço de uma lista grande, com o que a tela precisa para ir aos outros.
 *
 * @template-covariant T
 */
final readonly class Pagina
{
    public const int POR_PAGINA = 20;

    /**
     * @param list<T> $itens
     * @param int $numero página atual, a partir de 1
     * @param int $total itens na lista inteira
     */
    public function __construct(
        public array $itens,
        public int $numero,
        public int $total,
        public int $porPagina = self::POR_PAGINA,
    ) {
    }

    /**
     * Quantos itens pular para chegar a esta página.
     */
    public static function inicio(int $numero, int $porPagina = self::POR_PAGINA): int
    {
        return (max(1, $numero) - 1) * $porPagina;
    }

    public function ultima(): int
    {
        return max(1, (int) ceil($this->total / $this->porPagina));
    }

    public function anterior(): ?int
    {
        return $this->numero > 1 ? min($this->numero - 1, $this->ultima()) : null;
    }

    public function proxima(): ?int
    {
        return $this->numero < $this->ultima() ? $this->numero + 1 : null;
    }
}
