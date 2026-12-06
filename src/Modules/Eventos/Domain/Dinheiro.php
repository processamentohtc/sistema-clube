<?php

declare(strict_types=1);

namespace Clube\Modules\Eventos\Domain;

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
     * Converte um texto digitado (ex.: "50", "50,00", "1.234,56", "R$ 80,00")
     * em um valor em centavos. Aceita vírgula ou ponto como separador decimal.
     */
    public static function deTexto(string $texto): self
    {
        $t = trim($texto);
        if ($t === '') {
            return new self(0);
        }

        $t = str_replace(['R$', ' ', "\u{00a0}"], '', $t);
        if (str_contains($t, ',')) {
            // Formato brasileiro: ponto é milhar, vírgula é decimal.
            $t = str_replace('.', '', $t);
            $t = str_replace(',', '.', $t);
        }

        if (!is_numeric($t)) {
            throw new \InvalidArgumentException('Valor monetário inválido.');
        }

        return new self((int) round(((float) $t) * 100));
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
