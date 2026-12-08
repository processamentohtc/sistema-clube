<?php

declare(strict_types=1);

namespace Clube\Kernel\Support;

/**
 * Recado para a equipe, mostrado no topo das telas internas.
 */
final readonly class AvisoInterno
{
    /**
     * @param string $endereco tela onde resolver ou ver mais (caminho interno)
     */
    public function __construct(
        public string $texto,
        public string $endereco,
        public string $rotulo,
    ) {
    }
}
