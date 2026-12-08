<?php

declare(strict_types=1);

namespace Clube\Shared;

/**
 * Objeto de valor e-mail: formato válido, em minúsculas.
 */
final readonly class Email
{
    private string $valor;

    public function __construct(string $valor)
    {
        $valor = mb_strtolower(trim($valor));
        if (strlen($valor) > 254 || filter_var($valor, FILTER_VALIDATE_EMAIL) === false) {
            throw new \InvalidArgumentException('Confira o e-mail: ele deve ser como nome@exemplo.com.');
        }
        $this->valor = $valor;
    }

    public static function opcional(?string $valor): ?self
    {
        return trim((string) $valor) === '' ? null : new self((string) $valor);
    }

    public function valor(): string
    {
        return $this->valor;
    }
}
