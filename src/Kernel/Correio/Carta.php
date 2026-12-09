<?php

declare(strict_types=1);

namespace Clube\Kernel\Correio;

/**
 * Um e-mail, em texto simples: abre igual em qualquer aparelho, o leitor de tela lê bem e o
 * endereço de um link fica à vista, como convém a quem aprendeu a desconfiar.
 */
final readonly class Carta
{
    /**
     * @param list<string> $paragrafos
     */
    public function __construct(
        public string $para,
        public string $assunto,
        private string $nome,
        private array $paragrafos,
        private ?string $rotuloDoLink = null,
        private ?string $link = null,
    ) {
    }

    /**
     * @param string $link endereço completo (EnderecoOficial)
     */
    public function comLink(string $rotulo, string $link): self
    {
        return new self($this->para, $this->assunto, $this->nome, $this->paragrafos, $rotulo, $link);
    }

    public function texto(string $assinatura): string
    {
        $partes = ['Olá, ' . explode(' ', $this->nome)[0] . '.', ...$this->paragrafos];
        if ($this->link !== null) {
            array_splice($partes, 2, 0, [$this->rotuloDoLink . ":\n" . $this->link]); // logo depois do primeiro parágrafo
        }

        return implode("\n\n", [...$partes, $assinatura]) . "\n";
    }
}
