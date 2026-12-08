<?php

declare(strict_types=1);

namespace Clube\Kernel\Support;

/**
 * Um cartão do início do portal: o que importa para o associado agora.
 */
final readonly class Destaque
{
    /**
     * @param string $endereco tela que o cartão abre (caminho interno)
     * @param string|null $situacao frase curta em destaque, como "Falta pagar"
     * @param 'certo'|'atencao'|'info' $tipo
     * @param int $ordem menor aparece antes; até 50 para o que pede uma ação
     */
    public function __construct(
        public string $titulo,
        public string $texto,
        public string $endereco,
        public int $ordem,
        public ?string $situacao = null,
        public string $tipo = 'info',
    ) {
    }
}
