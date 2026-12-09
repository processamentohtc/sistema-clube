<?php

declare(strict_types=1);

namespace Clube\Kernel\Support;

/**
 * Um destino do menu, oferecido por um módulo.
 */
final readonly class ItemDeMenu
{
    /**
     * @param string $icone nome do símbolo em icones.svg
     * @param int $ordem menores primeiro
     * @param string|null $permissao sem ela, o item não aparece para a pessoa
     * @param list<string> $tambem outros endereços que pertencem a este destino: o item aparece como atual neles
     */
    public function __construct(
        public string $rotulo,
        public string $endereco,
        public string $icone,
        public int $ordem,
        public ?string $permissao = null,
        public array $tambem = [],
    ) {
    }
}
