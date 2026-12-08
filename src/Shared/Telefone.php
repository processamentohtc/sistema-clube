<?php

declare(strict_types=1);

namespace Clube\Shared;

/**
 * Objeto de valor telefone. Brasileiro com DDD (fixo ou celular), ou de outro
 * país começando com "+". Aceita a pontuação usual e guarda em um só formato.
 */
final readonly class Telefone
{
    private string $valor;

    public function __construct(string $valor)
    {
        $valor = trim($valor);
        $digitos = (string) preg_replace('/\D/', '', $valor);
        if (preg_match('/^\+?[\d\s().\-]+$/', $valor) !== 1) {
            throw $this->invalido();
        }

        $internacional = str_starts_with($valor, '+');
        if ($internacional && str_starts_with($digitos, '55')) {
            $digitos = substr($digitos, 2);
            $internacional = false;
        }

        if ($internacional) {
            if (preg_match('/^[1-9]\d{7,14}$/', $digitos) !== 1) {
                throw $this->invalido();
            }
            $this->valor = '+' . $digitos;

            return;
        }

        // DDD sem zero + 8 dígitos (fixo) ou 9 dígitos começando com 9 (celular).
        if (preg_match('/^([1-9]{2})(9\d{4}|[2-5]\d{3})(\d{4})$/', $digitos, $m) !== 1) {
            throw $this->invalido();
        }
        $this->valor = sprintf('(%s) %s-%s', $m[1], $m[2], $m[3]);
    }

    public static function opcional(?string $valor): ?self
    {
        return trim((string) $valor) === '' ? null : new self((string) $valor);
    }

    public function valor(): string
    {
        return $this->valor;
    }

    private function invalido(): \InvalidArgumentException
    {
        return new \InvalidArgumentException('Confira o telefone: informe o DDD e o número, como (11) 98888-0000.');
    }
}
