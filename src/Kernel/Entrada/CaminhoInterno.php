<?php

declare(strict_types=1);

namespace Clube\Kernel\Entrada;

/**
 * Endereço de uma tela DESTE sistema, como /portal/eventos/3. Serve para levar a pessoa a
 * um destino recebido de fora sem o risco de mandá-la a outro site.
 */
final readonly class CaminhoInterno
{
    public function __construct(public string $valor)
    {
        if (!self::valido($valor)) {
            throw new \InvalidArgumentException('Endereço inválido.');
        }
    }

    /**
     * Só letras, números, "-" e "_" entre barras simples: "//outro.site" e "/\\outro" não passam.
     */
    public static function valido(string $caminho): bool
    {
        return strlen($caminho) <= 200 && preg_match('#^(/[A-Za-z0-9_-]+)+$#D', $caminho) === 1;
    }
}
