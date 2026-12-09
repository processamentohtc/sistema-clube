<?php

declare(strict_types=1);

namespace Clube\Modules\Quadras\Application;

/**
 * O que a equipe preenche no cadastro de uma quadra, já lido e conferido campo a campo.
 */
final readonly class DadosDaQuadra
{
    public function __construct(
        public string $nome,
        public string $abre,
        public string $fecha,
        public int $duracao,
        public bool $aceitaReservas,
        public ?string $descricao = null,
    ) {
    }
}
