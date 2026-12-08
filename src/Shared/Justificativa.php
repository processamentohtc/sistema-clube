<?php

declare(strict_types=1);

namespace Clube\Shared;

/**
 * Por que a pessoa fez algo que não se desfaz com facilidade. Fica na auditoria.
 */
final readonly class Justificativa
{
    public const int MINIMO = 10;
    public const int MAXIMO = 500;

    public string $valor;

    public function __construct(string $valor)
    {
        $this->valor = trim($valor);
        $letras = mb_strlen((string) preg_replace('/[^\p{L}\p{N}]/u', '', $this->valor));
        if ($letras < self::MINIMO || mb_strlen($this->valor) > self::MAXIMO) {
            throw new \InvalidArgumentException('Explique o motivo em uma frase curta.');
        }
    }
}
