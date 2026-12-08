<?php

declare(strict_types=1);

namespace Clube\Modules\Identidade\Domain;

/**
 * Objeto de valor para uma senha sendo escolhida. O que protege é o tamanho e não
 * ser óbvia; exigir símbolos só leva a senhas fracas e esquecidas.
 */
final readonly class SenhaNova
{
    public const int TAMANHO_MINIMO = 10;

    /** Começos óbvios, já sem espaços, acentos e maiúsculas. */
    private const array OBVIAS = ['1234567890', '0123456789', '0987654321', 'qwertyuiop', 'senha', 'password', 'clubedetenis', 'mudar'];

    public string $valor;

    public function __construct(#[\SensitiveParameter] string $valor)
    {
        if (mb_strlen($valor) < self::TAMANHO_MINIMO) {
            throw new \DomainException(sprintf(
                'Escolha uma senha com pelo menos %d caracteres. Uma frase curta funciona bem.',
                self::TAMANHO_MINIMO,
            ));
        }

        $simples = (string) preg_replace('/[^a-z0-9]/', '', strtolower($valor));
        $letras = (string) preg_replace('/\d+$/', '', $simples);
        $obvia = count(array_unique(mb_str_split($valor))) < 5
            || in_array($simples, self::OBVIAS, true)
            || in_array($letras, self::OBVIAS, true);
        if ($obvia) {
            throw new \DomainException('Essa senha é fácil de adivinhar. Escolha outra; uma frase curta funciona bem.');
        }

        $this->valor = $valor;
    }

    /**
     * @param list<?string> $dados nome e e-mail da pessoa
     */
    public function recusarSeContem(array $dados): void
    {
        $simples = mb_strtolower($this->valor);
        foreach ($dados as $dado) {
            $dado = mb_strtolower((string) strtok((string) $dado, '@'));
            if (mb_strlen($dado) >= 4 && $simples === $dado) {
                throw new \DomainException('A senha não pode ser igual ao seu nome ou e-mail.');
            }
        }
    }
}
