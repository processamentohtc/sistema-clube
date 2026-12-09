<?php

declare(strict_types=1);

namespace Clube\Modules\Quadras\Infrastructure;

use Clube\Kernel\Module\DadosDeDemonstracao;
use Clube\Modules\Quadras\Domain\HoraDoDia;
use Clube\Modules\Quadras\Domain\Quadra;
use Clube\Modules\Quadras\Domain\QuadraRepository;

/**
 * Quadras fictícias, para as telas e os testes terem o que mostrar.
 */
final class QuadraDeDemonstracao implements DadosDeDemonstracao
{
    /** nome, descrição, abre, fecha, minutos de cada reserva */
    private const array QUADRAS = [
        ['Quadra 1', 'Saibro, com iluminação', '07:00', '22:00', 60],
        ['Quadra 2', 'Saibro, com iluminação', '07:00', '22:00', 60],
        ['Quadra 3', 'Rápida, coberta', '08:00', '20:00', 90],
    ];

    public function __construct(private readonly QuadraRepository $quadras)
    {
    }

    public function ordem(): int
    {
        return 50;
    }

    public function criar(): string
    {
        foreach (self::QUADRAS as [$nome, $descricao, $abre, $fecha, $duracao]) {
            if (!$this->quadras->nomeEmUso($nome)) {
                $this->quadras->salvar(new Quadra(null, $nome, HoraDoDia::deTexto($abre), HoraDoDia::deTexto($fecha), $duracao, true, $descricao));
            }
        }

        return 'Quadras: três quadras de demonstração garantidas.';
    }
}
