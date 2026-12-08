<?php

declare(strict_types=1);

namespace Clube\Kernel\Support;

/**
 * Reúne os recados que os módulos querem dar à equipe. Cada módulo registra uma
 * fonte ao ser ligado; o núcleo e as telas não sabem de onde vêm. As fontes só são
 * consultadas quando uma tela interna é montada.
 */
final class AvisosInternos
{
    /** @var list<\Closure(): list<AvisoInterno>> */
    private array $fontes = [];

    /**
     * @param \Closure(): list<AvisoInterno> $fonte
     */
    public function registrar(\Closure $fonte): void
    {
        $this->fontes[] = $fonte;
    }

    /**
     * @return list<AvisoInterno>
     */
    public function todos(): array
    {
        return array_merge(...array_map(static fn (\Closure $fonte): array => $fonte(), $this->fontes));
    }
}
