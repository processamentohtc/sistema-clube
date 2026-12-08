<?php

declare(strict_types=1);

namespace Clube\Kernel\Console;

use Clube\Kernel\Support\Relogio;
use Psr\Clock\ClockInterface;

/**
 * Cria os arquivos de um módulo novo a partir dos modelos em modelos/modulo. A árvore dos
 * modelos é a mesma do projeto, e as marcas (__Modulo__, __rotulo__...) valem no conteúdo e
 * no nome dos arquivos.
 */
final class GeradorDeModulo
{
    private const string MODELOS = __DIR__ . '/modelos/modulo';

    public function __construct(private readonly ClockInterface $relogio = new Relogio())
    {
    }

    /**
     * @param string $modulo plural e sem acento: Setores
     * @param string $entidade singular e sem acento: Setor
     * @param string $rotulos como se lê no plural: setores
     * @param string $rotulo como se lê no singular: setor
     * @return list<string> arquivos criados
     */
    public function gerar(
        string $raiz,
        string $modulo,
        string $entidade,
        string $rotulos,
        string $rotulo,
        bool $feminino,
        string $icone = 'modulo',
    ): array {
        foreach ([$modulo, $entidade] as $nome) {
            if (preg_match('/^[A-Z][a-z0-9]+(?:[A-Z][a-z0-9]+)*$/D', $nome) !== 1) {
                throw new \InvalidArgumentException("\"{$nome}\" não serve: use só letras sem acento, começando por maiúscula, como OrdensDeCompra.");
            }
        }
        foreach ([$rotulos, $rotulo] as $texto) {
            if (preg_match('/^\p{L}[\p{L} -]*$/uD', $texto) !== 1) {
                throw new \InvalidArgumentException("\"{$texto}\" não serve como nome nas telas: use só letras, espaços e hífen.");
            }
        }
        if ($modulo === $entidade) {
            throw new \InvalidArgumentException('O módulo (plural) e o registro (singular) precisam de nomes diferentes.');
        }
        if (is_dir($raiz . '/src/Modules/' . $modulo)) {
            throw new \InvalidArgumentException("O módulo {$modulo} já existe.");
        }

        $slug = self::separar($modulo, '-');
        $marcas = [
            '__Modulo__' => $modulo,
            '__Entidade__' => $entidade,
            '__variavel__' => lcfirst($entidade),
            '__variaveis__' => lcfirst($modulo),
            '__tabela__' => self::separar($modulo, '_'),
            '__chave__' => self::separar($modulo, '_'),
            '__slug__' => $slug,
            '__endereco__' => '/gestao/' . $slug,
            '__icone__' => $icone,
            '__rotulos__' => $rotulos,
            '__rotulo__' => $rotulo,
            '__Rotulos__' => mb_strtoupper(mb_substr($rotulos, 0, 1)) . mb_substr($rotulos, 1),
            '__Rotulo__' => mb_strtoupper(mb_substr($rotulo, 0, 1)) . mb_substr($rotulo, 1),
            '__instante__' => $this->relogio->now()->format('Y_m_d_His'),
            // Concordância: nov__o__, um__a__, est__e__.
            '__o__' => $feminino ? 'a' : 'o',
            '__a__' => $feminino ? 'a' : '',
            '__e__' => $feminino ? 'a' : 'e',
        ];

        $criados = [];
        foreach ($this->modelos() as $modelo) {
            $destino = strtr(substr($modelo, strlen(self::MODELOS) + 1, -strlen('.modelo')), $marcas);
            $caminho = $raiz . '/' . $destino;
            if (!is_dir(dirname($caminho))) {
                mkdir(dirname($caminho), 0o775, true);
            }
            file_put_contents($caminho, self::ordenarImportacoes(strtr((string) file_get_contents($modelo), $marcas)));
            $criados[] = $destino;
        }
        $this->ligar($raiz . '/config/modulos.php', $modulo);

        return $criados;
    }

    /**
     * Nome sugerido para as telas: OrdensDeCompra vira "ordens de compra".
     */
    public static function separar(string $nome, string $com = ' '): string
    {
        return strtolower((string) preg_replace('/(?<!^)[A-Z]/', $com . '$0', $nome));
    }

    /**
     * A ordem alfabética muda com o nome do módulo; o padrão de estilo a exige.
     */
    private static function ordenarImportacoes(string $codigo): string
    {
        return (string) preg_replace_callback('/(?:^use [^;]+;
)+/m', static function (array $bloco): string {
            $linhas = explode("
", rtrim($bloco[0]));
            usort($linhas, static fn (string $a, string $b): int => strcasecmp(strtr($a, '\;', '  '), strtr($b, '\;', '  ')));

            return implode("
", $linhas) . "
";
        }, $codigo, 1);
    }

    /**
     * @return list<string>
     */
    private function modelos(): array
    {
        $modelos = [];
        $pastas = new \RecursiveDirectoryIterator(self::MODELOS, \FilesystemIterator::SKIP_DOTS | \FilesystemIterator::UNIX_PATHS);
        foreach (new \RecursiveIteratorIterator($pastas) as $arquivo) {
            $modelos[] = self::MODELOS . substr((string) $arquivo, strlen(self::MODELOS));
        }
        sort($modelos);

        return $modelos;
    }

    /**
     * Acrescenta o módulo no fim da lista dos ligados.
     */
    private function ligar(string $lista, string $modulo): void
    {
        $conteudo = (string) file_get_contents($lista);
        $linha = sprintf("    \\Clube\\Modules\\%1\$s\\%1\$sModule::class,\n", $modulo);
        file_put_contents($lista, (string) preg_replace('/^\];\s*$/m', addcslashes($linha, '\\$') . "];\n", $conteudo, 1));
    }
}
