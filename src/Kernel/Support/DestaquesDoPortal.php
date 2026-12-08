<?php

declare(strict_types=1);

namespace Clube\Kernel\Support;

/**
 * Reúne o que os módulos querem mostrar no início do portal. Cada um registra uma fonte
 * ao ser ligado; a tela não sabe de onde vêm os cartões. É o mesmo arranjo dos avisos
 * da equipe (AvisosInternos).
 */
final class DestaquesDoPortal
{
    /** @var list<\Closure(int): list<Destaque>> */
    private array $fontes = [];

    /**
     * @param \Closure(int): list<Destaque> $fonte recebe o id do associado
     */
    public function registrar(\Closure $fonte): void
    {
        $this->fontes[] = $fonte;
    }

    /**
     * @return list<Destaque>
     */
    public function para(int $associadoId): array
    {
        $destaques = array_merge(...array_map(static fn (\Closure $fonte): array => $fonte($associadoId), $this->fontes));
        usort($destaques, static fn (Destaque $a, Destaque $b): int => $a->ordem <=> $b->ordem);

        return $destaques;
    }
}
