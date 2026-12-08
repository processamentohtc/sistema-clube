<?php

declare(strict_types=1);

namespace Clube\Shared;

/**
 * Objeto de valor nome de pessoa. Só recusa o que com certeza não é nome: nomes
 * reais têm apóstrofo, hífen, ponto, partícula e alfabetos variados.
 */
final readonly class NomeDePessoa
{
    public const int TAMANHO_MAXIMO = 120;

    private string $valor;

    public function __construct(string $valor)
    {
        $valor = trim((string) preg_replace('/\s+/u', ' ', $valor));
        $tamanho = mb_strlen($valor);
        if ($tamanho < 2 || $tamanho > self::TAMANHO_MAXIMO || preg_match('/\p{L}/u', $valor) !== 1) {
            throw new \InvalidArgumentException('Confira o nome: ele deve ter de 2 a 120 letras.');
        }
        // Formulário público atrai divulgação de endereços no lugar do nome.
        if (preg_match('#://|\bwww\.#i', $valor) === 1) {
            throw new \InvalidArgumentException('Confira o nome: ele não pode conter endereço de internet.');
        }
        $this->valor = $valor;
    }

    public function valor(): string
    {
        return $this->valor;
    }
}
