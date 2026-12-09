<?php

declare(strict_types=1);

namespace Clube\Kernel\Ambiente;

/**
 * Reúne o que precisa estar certo antes de publicar. Cada módulo acrescenta o seu em register().
 */
final class ConferenciaDoAmbiente
{
    /** @var list<\Closure(): list<Verificacao>> */
    private array $fontes = [];

    public function __construct(private readonly VerificacoesDoNucleo $nucleo)
    {
    }

    /**
     * @param \Closure(): list<Verificacao> $fonte
     */
    public function registrar(\Closure $fonte): void
    {
        $this->fontes[] = $fonte;
    }

    /**
     * @return list<Verificacao>
     */
    public function conferir(): array
    {
        $resultado = [];
        foreach ([...$this->nucleo->todas(), ...$this->fontes] as $fonte) {
            try {
                $resultado = [...$resultado, ...$fonte()];
            } catch (\Throwable $e) { // sem banco, por exemplo: o resto ainda vale a pena conferir
                $resultado[] = Verificacao::erro('Uma conferência não pôde ser feita: ' . $e->getMessage());
            }
        }

        return $resultado;
    }

    /**
     * @return list<string>
     */
    public function erros(): array
    {
        return array_values(array_map(
            static fn (Verificacao $v): string => $v->texto,
            array_filter($this->conferir(), static fn (Verificacao $v): bool => $v->nivel === Verificacao::ERRO),
        ));
    }
}
