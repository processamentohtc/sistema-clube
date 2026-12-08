<?php

declare(strict_types=1);

namespace Clube\Kernel\Support;

use Nyholm\Psr7\Factory\Psr17Factory;
use Psr\Http\Message\ResponseInterface;

/**
 * Planilha para baixar, que abre certa no Excel em português (ponto e vírgula, acentos).
 *
 * Um texto que começa com "=" vira fórmula ao abrir e poderia executar algo no computador de
 * quem baixou: aqui ele é neutralizado (ADR 0006).
 */
final class Planilha
{
    public function __construct(private readonly Psr17Factory $psr17)
    {
    }

    /**
     * @param list<string> $cabecalho
     * @param iterable<list<string|int|null>> $linhas
     */
    public function baixar(string $arquivo, array $cabecalho, iterable $linhas): ResponseInterface
    {
        $texto = "\u{FEFF}" . self::linha($cabecalho);
        foreach ($linhas as $linha) {
            $texto .= self::linha($linha);
        }

        $resposta = $this->psr17->createResponse()
            ->withHeader('Content-Type', 'text/csv; charset=utf-8')
            ->withHeader('Content-Disposition', 'attachment; filename="' . $arquivo . '"');
        $resposta->getBody()->write($texto);

        return $resposta;
    }

    /**
     * @param list<string|int|null> $celulas
     */
    private static function linha(array $celulas): string
    {
        return implode(';', array_map(self::celula(...), $celulas)) . "\r\n";
    }

    private static function celula(string|int|null $valor): string
    {
        $texto = (string) $valor;
        if (is_string($valor) && preg_match('/^[\s]*[=+\-@|%]/u', $texto) === 1) {
            $texto = "'" . $texto;
        }

        return '"' . str_replace('"', '""', $texto) . '"';
    }
}
