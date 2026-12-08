<?php

declare(strict_types=1);

namespace Clube\Shared;

/**
 * Um texto como as pessoas procuram: sem acento, minúsculo e com espaços simples. "JOÃO
 * D'Ávila" é achado por "joao d'avila".
 *
 * Com várias palavras, acha quem tem todas, na ordem: "carlos andrade" acha "Carlos Eduardo
 * Andrade".
 *
 * Cada banco trata acento e maiúscula de um jeito. Por isso a tabela guarda uma coluna com
 * o texto já preparado, e a busca prepara o termo do mesmo modo (ADR 0007):
 *
 *     'busca' => TextoDeBusca::de($nome)                        // ao gravar
 *     "busca LIKE ? ESCAPE '!'", [TextoDeBusca::trecho($termo)]  // ao procurar
 */
final class TextoDeBusca
{
    private const array SEM_ACENTO = [
        'á' => 'a', 'à' => 'a', 'â' => 'a', 'ã' => 'a', 'ä' => 'a', 'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
        'í' => 'i', 'ì' => 'i', 'î' => 'i', 'ï' => 'i', 'ó' => 'o', 'ò' => 'o', 'ô' => 'o', 'õ' => 'o', 'ö' => 'o',
        'ú' => 'u', 'ù' => 'u', 'û' => 'u', 'ü' => 'u', 'ç' => 'c', 'ñ' => 'n',
    ];

    public static function de(string ...$textos): string
    {
        $texto = strtr(mb_strtolower(implode(' ', $textos)), self::SEM_ACENTO);

        return trim((string) preg_replace('/\s+/u', ' ', $texto));
    }

    /**
     * A mesma busca, em um texto que não está no banco.
     */
    public static function acha(string $termo, string $texto): bool
    {
        $palavras = array_map(static fn (string $palavra): string => preg_quote($palavra, '/'), explode(' ', self::de($termo)));

        return preg_match('/' . implode('.*', $palavras) . '/su', self::de($texto)) === 1;
    }

    /**
     * Para usar com LIKE ? ESCAPE '!': acha em qualquer parte, e "%" e "_" digitados valem como texto.
     */
    public static function trecho(string $termo): string
    {
        return '%' . strtr(self::de($termo), ['!' => '!!', '%' => '!%', '_' => '!_', ' ' => '%']) . '%';
    }
}
