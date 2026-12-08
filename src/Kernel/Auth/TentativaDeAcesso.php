<?php

declare(strict_types=1);

namespace Clube\Kernel\Auth;

final readonly class TentativaDeAcesso
{
    /**
     * @param array<string,string> $dados o que o meio leu do formulário
     * @param int|null $usuarioId pessoa já identificada; o meio confere se é ELA
     * @param array<string,string> $estado o que o meio pediu para guardar na etapa anterior
     */
    public function __construct(
        public array $dados,
        public ?int $usuarioId = null,
        public array $estado = [],
    ) {
    }
}
