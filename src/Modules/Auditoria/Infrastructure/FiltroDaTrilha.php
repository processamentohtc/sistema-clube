<?php

declare(strict_types=1);

namespace Clube\Modules\Auditoria\Infrastructure;

/**
 * O que a pessoa quer ver da trilha.
 */
final readonly class FiltroDaTrilha
{
    /**
     * @param \DateTimeImmutable|null $de primeiro dia, na hora do clube
     * @param \DateTimeImmutable|null $ate último dia, inteiro
     * @param string $tipo tipo do registro afetado, para ver o histórico dele
     */
    public function __construct(
        public string $termo = '',
        public ?\DateTimeImmutable $de = null,
        public ?\DateTimeImmutable $ate = null,
        public string $modulo = '',
        public bool $sensivel = false,
        public string $tipo = '',
        public string $registro = '',
    ) {
    }

    public function deUmRegistro(): bool
    {
        return $this->tipo !== '' && $this->registro !== '';
    }

    /**
     * Para os links das páginas e da exportação manterem o filtro.
     *
     * @return array<string,string>
     */
    public function paraEndereco(): array
    {
        return array_filter([
            'busca' => $this->termo,
            'de' => $this->de?->format('Y-m-d') ?? '',
            'ate' => $this->ate?->format('Y-m-d') ?? '',
            'modulo' => $this->modulo,
            'sensivel' => $this->sensivel ? '1' : '',
            'tipo' => $this->tipo,
            'registro' => $this->registro,
        ], static fn (string $v): bool => $v !== '');
    }

    /**
     * O filtro em palavras, para o relatório e para a própria trilha.
     */
    public function emPalavras(): string
    {
        $partes = array_filter([
            $this->de !== null ? 'de ' . $this->de->format('d/m/Y') : null,
            $this->ate !== null ? 'até ' . $this->ate->format('d/m/Y') : null,
            $this->deUmRegistro() ? $this->tipo . ' nº ' . $this->registro : null,
            $this->modulo !== '' ? 'módulo ' . $this->modulo : null,
            $this->sensivel ? 'só o que é sensível' : null,
            $this->termo !== '' ? 'com “' . $this->termo . '”' : null,
        ]);

        return $partes === [] ? 'todo o período' : implode(', ', $partes);
    }
}
