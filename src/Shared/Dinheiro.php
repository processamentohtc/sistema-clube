<?php

declare(strict_types=1);

namespace Clube\Shared;

/**
 * Objeto de valor para dinheiro, guardado em CENTAVOS (int) para evitar os
 * erros de ponto flutuante. Reutilizável pela taxa de evento e, adiante, pelo
 * pagamento da inscrição.
 */
final readonly class Dinheiro
{
    public function __construct(private int $centavos)
    {
        if ($centavos < 0) {
            throw new \InvalidArgumentException('Valor monetário não pode ser negativo.');
        }
    }

    public static function zero(): self
    {
        return new self(0);
    }

    /**
     * Converte um texto digitado (ex.: "50", "50,00", "1.234,56", "R$ 80,00", "80.50")
     * em centavos. Ponto seguido de três dígitos é separador de milhar: "1.234" é mil
     * duzentos e trinta e quatro.
     */
    public static function deTexto(string $texto): self
    {
        $t = str_replace(['R$', ' ', "\u{00a0}"], '', trim($texto));
        if ($t === '') {
            return new self(0);
        }

        // Até 9 dígitos antes da vírgula: cabe com folga e não estoura o inteiro.
        $brasileiro = '/^(\d{1,3}(?:\.\d{3}){1,2}|\d{1,9})(?:,(\d{1,2}))?$/';
        $comPonto = '/^(\d{1,9})\.(\d{1,2})$/';
        if (preg_match($brasileiro, $t, $m) !== 1 && preg_match($comPonto, $t, $m) !== 1) {
            throw new \InvalidArgumentException('Confira o valor: use um formato como 50,00.');
        }

        return new self((int) str_replace('.', '', $m[1]) * 100 + (int) str_pad($m[2] ?? '', 2, '0'));
    }

    public function centavos(): int
    {
        return $this->centavos;
    }

    public function ehZero(): bool
    {
        return $this->centavos === 0;
    }

    /**
     * Valor em reais para preencher um campo de formulário (ex.: "80.00").
     */
    public function emReais(): string
    {
        return number_format($this->centavos / 100, 2, '.', '');
    }

    /**
     * Rótulo para humanos (ex.: "R$ 1.234,56" ou "Gratuito").
     */
    public function formatado(): string
    {
        if ($this->centavos === 0) {
            return 'Gratuito';
        }

        return 'R$ ' . number_format($this->centavos / 100, 2, ',', '.');
    }
}
