<?php

declare(strict_types=1);

namespace Clube\Tests\Arquitetura;

/**
 * Leitura do código-fonte para os testes de arquitetura. Trabalha sobre os
 * tokens do PHP: comentários nunca contam como uso.
 */
final class CodigoFonte
{
    public static function raiz(): string
    {
        return dirname(__DIR__, 2);
    }

    /**
     * Caminhos relativos à raiz, com "/", em ordem.
     *
     * @return list<string>
     */
    public static function arquivos(string $pasta, string $extensao): array
    {
        $arquivos = [];
        $iterador = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(
            self::raiz() . '/' . $pasta,
            \FilesystemIterator::SKIP_DOTS,
        ));
        foreach ($iterador as $arquivo) {
            if ($arquivo instanceof \SplFileInfo && str_ends_with($arquivo->getFilename(), $extensao)) {
                $relativo = substr($arquivo->getPathname(), strlen(self::raiz()) + 1);
                $arquivos[] = str_replace('\\', '/', $relativo);
            }
        }
        sort($arquivos);

        return $arquivos;
    }

    /**
     * Todas as telas: as comuns e as de cada módulo.
     *
     * @return list<string>
     */
    public static function telas(): array
    {
        return [...self::arquivos('resources/views', '.twig'), ...self::arquivos('src/Modules', '.twig')];
    }

    public static function ler(string $arquivo): string
    {
        return (string) file_get_contents(self::raiz() . '/' . $arquivo);
    }

    /**
     * O código PHP sem comentários.
     */
    public static function semComentarios(string $arquivo): string
    {
        $codigo = '';
        foreach (\PhpToken::tokenize(self::ler($arquivo)) as $token) {
            if (!$token->is([T_COMMENT, T_DOC_COMMENT])) {
                $codigo .= $token->text;
            }
        }

        return $codigo;
    }

    /**
     * Classes de outros namespaces citadas no arquivo (imports e nomes completos).
     *
     * @return list<string>
     */
    public static function dependencias(string $arquivo): array
    {
        $nomes = [];
        $tokens = \PhpToken::tokenize(self::ler($arquivo));
        foreach ($tokens as $i => $token) {
            if ($token->is([T_NAME_QUALIFIED, T_NAME_FULLY_QUALIFIED])) {
                $nomes[] = ltrim($token->text, '\\');
            }
            // "use PDO;" é um nome simples, sem barra.
            if ($token->is(T_USE) && ($tokens[$i + 2] ?? null)?->is(T_STRING) === true) {
                $nomes[] = $tokens[$i + 2]->text;
            }
        }

        return array_values(array_unique($nomes));
    }

    /**
     * Arquivos cujo código (sem comentários) contém o padrão.
     *
     * @param list<string> $arquivos
     * @return list<string>
     */
    public static function queContem(string $padrao, array $arquivos): array
    {
        return array_values(array_filter(
            $arquivos,
            static fn (string $arquivo): bool => preg_match(
                $padrao,
                str_ends_with($arquivo, '.php') ? self::semComentarios($arquivo) : self::ler($arquivo),
            ) === 1,
        ));
    }
}
