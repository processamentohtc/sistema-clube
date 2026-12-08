<?php

declare(strict_types=1);

namespace Clube\Kernel\Audit;

/**
 * O que a conferência da trilha encontrou.
 */
final readonly class ResultadoDaConferencia
{
    /**
     * @param int $ateNumero último registro da corrente
     * @param string $resumo dele: guarde fora do servidor para comparar depois
     * @param string|null $problema nulo se a corrente está inteira
     */
    public function __construct(
        public \DateTimeImmutable $feitaEm,
        public int $conferidos,
        public int $ateNumero,
        public string $resumo,
        public ?string $problema,
    ) {
    }

    public function integra(): bool
    {
        return $this->problema === null;
    }
}
