<?php

declare(strict_types=1);

namespace Clube\Kernel\Entrada;

/**
 * Normalização de texto externo. Não "limpa" conteúdo: sinais como < ' " fazem
 * parte do que a pessoa escreveu e são neutralizados na saída (ADR 0006). Aqui só
 * sai o que não se vê e serve para enganar ou quebrar telas e registros.
 */
final class Texto
{
    /** Espaços de largura zero e marcas que invertem a direção do texto na tela. */
    private const string INVISIVEIS = '\x{200B}\x{200E}\x{200F}\x{202A}-\x{202E}\x{2060}\x{2066}-\x{2069}\x{FEFF}';

    private const string ESPACOS = '\s\x{00A0}\x{2000}-\x{200A}\x{2028}\x{2029}\x{202F}\x{3000}';

    /**
     * Uma linha, com espaços simples e sem sobras nas pontas. Nulo se não for UTF-8.
     */
    public static function linha(string $texto): ?string
    {
        $texto = self::composto($texto);
        if ($texto === null) {
            return null;
        }
        $texto = (string) preg_replace('/[' . self::ESPACOS . ']+/u', ' ', $texto);

        return trim((string) preg_replace('/[\p{Cc}' . self::INVISIVEIS . ']/u', '', $texto));
    }

    /**
     * Mantém as quebras de linha, padronizadas. Nulo se não for UTF-8.
     */
    public static function paragrafos(string $texto): ?string
    {
        $texto = self::composto($texto);
        if ($texto === null) {
            return null;
        }
        $texto = (string) preg_replace('/\r\n?|\x{2028}|\x{2029}/u', "\n", $texto);

        return trim((string) preg_replace('/(?![\n\t])[\p{Cc}' . self::INVISIVEIS . ']/u', '', $texto));
    }

    /**
     * Versão segura para log e auditoria: nunca falha, sempre cabe.
     */
    public static function paraRegistro(string $texto, int $maximo): string
    {
        return mb_substr((string) self::linha(mb_scrub(substr($texto, 0, $maximo * 4), 'UTF-8')), 0, $maximo);
    }

    /**
     * Letras acentuadas em um só formato (NFC): "é" digitado de dois jeitos vira o mesmo.
     */
    private static function composto(string $texto): ?string
    {
        if (!mb_check_encoding($texto, 'UTF-8')) {
            return null;
        }
        $composto = \Normalizer::normalize($texto, \Normalizer::FORM_C);

        return $composto === false ? null : $composto;
    }
}
