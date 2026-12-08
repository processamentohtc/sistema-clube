<?php

declare(strict_types=1);

namespace Clube\Shared;

use InvalidArgumentException;

/**
 * Objeto de valor CPF: valida e normaliza (11 dígitos). Imutável.
 */
final class Cpf
{
    private readonly string $valor;

    public function __construct(string $valor)
    {
        $digitos = preg_replace('/\D/', '', $valor) ?? '';
        if (!self::ehValido($digitos)) {
            throw new InvalidArgumentException('Confira o CPF: os números não conferem.');
        }
        $this->valor = $digitos;
    }

    public function valor(): string
    {
        return $this->valor;
    }

    public function formatado(): string
    {
        return sprintf(
            '%s.%s.%s-%s',
            substr($this->valor, 0, 3),
            substr($this->valor, 3, 3),
            substr($this->valor, 6, 3),
            substr($this->valor, 9, 2),
        );
    }

    /**
     * O bastante para reconhecer, sem expor: ***.982.247-**
     */
    public function mascarado(): string
    {
        return sprintf('***.%s.%s-**', substr($this->valor, 3, 3), substr($this->valor, 6, 3));
    }

    public function __toString(): string
    {
        return $this->valor;
    }

    private static function ehValido(string $cpf): bool
    {
        if (strlen($cpf) !== 11 || preg_match('/^(\d)\1{10}$/', $cpf)) {
            return false;
        }

        for ($posicao = 9; $posicao < 11; $posicao++) {
            $soma = 0;
            for ($i = 0; $i < $posicao; $i++) {
                $soma += (int) $cpf[$i] * (($posicao + 1) - $i);
            }
            $digito = ((10 * $soma) % 11) % 10;
            if ((int) $cpf[$posicao] !== $digito) {
                return false;
            }
        }

        return true;
    }
}
