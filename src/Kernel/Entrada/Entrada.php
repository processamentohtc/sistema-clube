<?php

declare(strict_types=1);

namespace Clube\Kernel\Entrada;

use Psr\Http\Message\ServerRequestInterface;

/**
 * Porta única para o que vem de fora. Toda entrada é hostil (ADR 0006).
 *
 * Os campos só podem ser lidos dentro de {@see ler}, que lança EntradaInvalida se
 * algum não passar. Não há como obter um valor e esquecer de conferi-lo:
 *
 *     $entrada = Entrada::doFormulario($request);
 *     $dados = $entrada->ler(static fn (Leitor $l): NovoEvento => new NovoEvento(
 *         titulo: $l->texto('titulo', 'Título', 150),
 *         vagas: $l->inteiroOpcional('vagas', 'Vagas', 0, 100000),
 *     ));
 *
 * Campo não declarado na leitura é ignorado.
 */
final class Entrada
{
    /** @var array<string,string> */
    private array $erros = [];

    /** @var array<string,mixed> */
    private array $valores = [];

    /**
     * @param array<array-key,mixed> $dados
     */
    private function __construct(private readonly array $dados)
    {
    }

    public static function doFormulario(ServerRequestInterface $request): self
    {
        $corpo = $request->getParsedBody();

        return new self(is_array($corpo) ? $corpo : []);
    }

    /**
     * Parâmetros depois do "?" no endereço.
     */
    public static function doEndereco(ServerRequestInterface $request): self
    {
        return new self($request->getQueryParams());
    }

    /**
     * Dados já decodificados de outra origem externa (JSON, arquivo, sistema legado).
     *
     * @param array<array-key,mixed> $dados
     */
    public static function de(array $dados): self
    {
        return new self($dados);
    }

    /**
     * Os dois campos que toda lista recebe no endereço. Valor estranho não é erro: volta ao
     * começo da lista, sem filtro.
     *
     * @return array{string, int} termo procurado e número da página
     */
    public static function daLista(ServerRequestInterface $request): array
    {
        $entrada = self::doEndereco($request);
        try {
            return $entrada->ler(static fn (Leitor $l): array => [
                $l->textoOpcional('busca', 'Busca', 100) ?? '',
                $l->inteiroOpcional('pagina', 'Página', 1, 100_000) ?? 1,
            ]);
        } catch (EntradaInvalida) {
            return ['', 1];
        }
    }

    /**
     * A opção escolhida em um filtro da lista (componente t.filtros), ou "" se nenhuma ou estranha.
     *
     * @param list<string> $opcoes
     */
    public static function filtroDaLista(ServerRequestInterface $request, string $nome, array $opcoes): string
    {
        try {
            return self::doEndereco($request)->ler(static fn (Leitor $l): string => $l->opcaoOpcional($nome, 'Filtro', $opcoes) ?? '');
        } catch (EntradaInvalida) {
            return '';
        }
    }

    /**
     * @template T
     * @param \Closure(Leitor): T $leitura
     * @return T
     * @throws EntradaInvalida
     */
    public function ler(\Closure $leitura): mixed
    {
        $leitor = new Leitor($this->dados);
        $resultado = $leitura($leitor);

        $this->erros = $leitor->erros();
        $this->valores = $leitor->valores();
        if ($this->erros !== []) {
            throw new EntradaInvalida($this->erros);
        }

        return $resultado;
    }

    /**
     * Mensagem de cada campo recusado na última leitura.
     *
     * @return array<string,string>
     */
    public function erros(): array
    {
        return $this->erros;
    }

    /**
     * O que foi lido, já normalizado, para remontar o formulário. Nunca contém
     * segredos nem campos não declarados.
     *
     * @return array<string,mixed>
     */
    public function valores(): array
    {
        return $this->valores;
    }
}
