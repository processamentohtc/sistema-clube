<?php

declare(strict_types=1);

namespace Clube\Kernel\Entrada;

use Clube\Shared\Justificativa;

/**
 * Lê campos externos conferindo tipo, tamanho e formato, e anota um erro por
 * campo. Só existe dentro de {@see Entrada::ler}, que barra o resultado se
 * houver erro; por isso, após um erro, os métodos podem devolver um valor neutro.
 */
final class Leitor
{
    /** @var array<string,string> */
    private array $erros = [];

    /** @var array<string,mixed> */
    private array $valores = [];

    /**
     * @param array<array-key,mixed> $dados
     */
    public function __construct(private readonly array $dados)
    {
    }

    /**
     * Texto obrigatório, de uma linha.
     */
    public function texto(string $campo, string $rotulo, int $maximo = 200, Regra ...$regras): string
    {
        $valor = $this->linha($campo, $rotulo, $maximo, $regras);
        if ($valor === '') {
            $this->recusar($campo, sprintf('Preencha o campo “%s”.', $rotulo));
        }

        return $valor;
    }

    /**
     * Texto de uma linha; nulo se vier vazio.
     */
    public function textoOpcional(string $campo, string $rotulo, int $maximo = 200, Regra ...$regras): ?string
    {
        $valor = $this->linha($campo, $rotulo, $maximo, $regras);

        return $valor === '' ? null : $valor;
    }

    /**
     * Texto com parágrafos; nulo se vier vazio.
     */
    public function textoLongoOpcional(string $campo, string $rotulo, int $maximo = 5000): ?string
    {
        $bruto = $this->bruto($campo, $rotulo);
        $valor = $this->normalizado($campo, $rotulo, $bruto, Texto::paragrafos(...), $maximo);
        $this->valores[$campo] = $valor;

        return $valor === '' ? null : $valor;
    }

    /**
     * Senha ou código secreto: conferido só no tipo e no tamanho. Nunca é
     * normalizado, cortado nem devolvido ao formulário.
     */
    public function segredo(string $campo, string $rotulo, int $maximo = 1024, Regra ...$regras): string
    {
        $valor = $this->bruto($campo, $rotulo);
        if ($valor === '') {
            $this->recusar($campo, sprintf('Preencha o campo “%s”.', $rotulo));
        }
        if (strlen($valor) > $maximo) {
            $this->recusar($campo, sprintf('O campo “%s” está longo demais.', $rotulo));

            return '';
        }
        if (!isset($this->erros[$campo])) {
            $this->aplicar($regras, $campo, $valor);
        }

        return $valor;
    }

    public function inteiroOpcional(string $campo, string $rotulo, int $minimo, int $maximo): ?int
    {
        $texto = $this->linha($campo, $rotulo, 20, []);
        if ($texto === '') {
            return null;
        }

        $valor = filter_var($texto, FILTER_VALIDATE_INT, ['options' => [
            'min_range' => $minimo,
            'max_range' => $maximo,
        ]]);
        if ($valor === false) {
            $this->recusar($campo, sprintf('Em “%s”, informe um número inteiro de %d a %d.', $rotulo, $minimo, $maximo));

            return null;
        }

        return $valor;
    }

    /**
     * Uma das opções oferecidas; sem o campo, vale o padrão.
     *
     * @param list<string> $opcoes
     */
    public function opcao(string $campo, string $rotulo, array $opcoes, string $padrao): string
    {
        return $this->opcaoOpcional($campo, $rotulo, $opcoes) ?? $padrao;
    }

    /**
     * @param list<string> $opcoes
     */
    public function opcaoOpcional(string $campo, string $rotulo, array $opcoes): ?string
    {
        $valor = $this->linha($campo, $rotulo, 100, []);
        if ($valor === '') {
            return null;
        }
        if (!in_array($valor, $opcoes, true)) {
            $this->recusar($campo, sprintf('Escolha uma das opções de “%s”.', $rotulo));

            return null;
        }

        return $valor;
    }

    /**
     * O motivo de algo que não se desfaz com facilidade. Use com a tela justificar.html.twig.
     */
    public function justificativa(): string
    {
        $motivo = $this->textoLongoOpcional('justificativa', 'Motivo', Justificativa::MAXIMO) ?? '';
        $problema = (new Aceito(static fn (string $v): Justificativa => new Justificativa($v)))->conferir($motivo);
        if ($problema !== null) {
            $this->recusar('justificativa', $problema);
        }

        return $motivo;
    }

    /**
     * Dia de um calendário (campo type="date"), na hora do clube.
     */
    public function diaOpcional(string $campo, string $rotulo): ?\DateTimeImmutable
    {
        $valor = $this->textoOpcional($campo, $rotulo, 10);
        if ($valor === null) {
            return null;
        }
        $dia = \DateTimeImmutable::createFromFormat('!Y-m-d', $valor);
        if ($dia === false || $dia->format('Y-m-d') !== $valor || (int) $dia->format('Y') < 1900) {
            $this->recusar($campo, sprintf('Confira a data em “%s”.', $rotulo));

            return null;
        }

        return $dia;
    }

    /**
     * Caixa de marcar.
     */
    public function marcado(string $campo): bool
    {
        $marcado = ($this->dados[$campo] ?? null) === '1';
        $this->valores[$campo] = $marcado ? '1' : '';

        return $marcado;
    }

    /**
     * Várias caixas de marcar com o mesmo nome (nome="papeis[]"). Só aceita as opções oferecidas.
     *
     * @param list<string> $opcoes
     * @return list<string>
     */
    public function marcados(string $campo, string $rotulo, array $opcoes): array
    {
        $recebidos = $this->dados[$campo] ?? [];
        $validos = is_array($recebidos) ? array_values(array_intersect($opcoes, array_filter($recebidos, is_string(...)))) : [];
        if (!is_array($recebidos) || count($validos) !== count($recebidos)) {
            $this->recusar($campo, sprintf('Em “%s”, escolha entre as opções da lista.', $rotulo));
        }
        $this->valores[$campo] = $validos;

        return $validos;
    }

    /**
     * Linhas repetidas do formulário, em que cada coluna chega como uma lista
     * (nome="dep_nome[]"). Linha com a primeira coluna vazia é ignorada.
     *
     * @template C of string
     * @param non-empty-array<C,string> $colunas nome da coluna => campo do formulário
     * @return list<array<C,string>>
     */
    public function linhas(string $chave, string $rotulo, array $colunas, int $maximoDeLinhas, int $tamanho = 120): array
    {
        $principal = $this->dados[reset($colunas)] ?? [];
        if (!is_array($principal) || count($principal) > $maximoDeLinhas) {
            $this->recusar($chave, sprintf('Em “%s”, informe no máximo %d.', $rotulo, $maximoDeLinhas));
            $this->valores[$chave] = [];

            return [];
        }

        $linhas = [];
        foreach (array_keys($principal) as $i) {
            $linha = [];
            foreach ($colunas as $coluna => $campo) {
                $lista = $this->dados[$campo] ?? [];
                $celula = is_array($lista) ? ($lista[$i] ?? '') : null;
                $linha[$coluna] = $this->celula($chave, $rotulo, $celula, $tamanho);
            }
            if (reset($linha) !== '') {
                $linhas[] = $linha;
            }
        }
        $this->valores[$chave] = $linhas;

        return $linhas;
    }

    /**
     * @return array<string,string>
     */
    public function erros(): array
    {
        return $this->erros;
    }

    /**
     * @return array<string,mixed>
     */
    public function valores(): array
    {
        return $this->valores;
    }

    /**
     * @param array<array-key,Regra> $regras
     */
    private function linha(string $campo, string $rotulo, int $maximo, array $regras): string
    {
        $bruto = $this->bruto($campo, $rotulo);
        $valor = $this->normalizado($campo, $rotulo, $bruto, Texto::linha(...), $maximo);
        $this->valores[$campo] = $valor;

        if ($valor !== '' && !isset($this->erros[$campo])) {
            $this->aplicar($regras, $campo, $valor);
        }

        return $valor;
    }

    /**
     * @param array<array-key,Regra> $regras
     */
    private function aplicar(array $regras, string $campo, #[\SensitiveParameter] string $valor): void
    {
        foreach ($regras as $regra) {
            $erro = $regra->conferir($valor);
            if ($erro !== null) {
                $this->recusar($campo, $erro);
            }
        }
    }

    private function celula(string $chave, string $rotulo, mixed $celula, int $tamanho): string
    {
        if (!is_string($celula)) {
            $this->recusar($chave, sprintf('Não foi possível ler o campo “%s”.', $rotulo));

            return '';
        }

        return $this->normalizado($chave, $rotulo, $celula, Texto::linha(...), $tamanho);
    }

    private function bruto(string $campo, string $rotulo): string
    {
        $valor = $this->dados[$campo] ?? '';
        if (is_int($valor)) {
            return (string) $valor; // JSON
        }
        if (!is_string($valor)) {
            $this->recusar($campo, sprintf('Não foi possível ler o campo “%s”.', $rotulo));

            return '';
        }

        return $valor;
    }

    /**
     * @param \Closure(string): ?string $normalizar
     */
    private function normalizado(string $campo, string $rotulo, string $bruto, \Closure $normalizar, int $maximo): string
    {
        $valor = $normalizar($bruto);
        if ($valor === null) {
            $this->recusar($campo, sprintf('O campo “%s” tem caracteres que não pudemos ler.', $rotulo));

            return '';
        }
        if (mb_strlen($valor) > $maximo) {
            $this->recusar($campo, sprintf('Em “%s”, use até %d caracteres.', $rotulo, $maximo));
        }

        return $valor;
    }

    private function recusar(string $campo, string $mensagem): void
    {
        $this->erros[$campo] ??= $mensagem; // o primeiro erro explica melhor
    }
}
