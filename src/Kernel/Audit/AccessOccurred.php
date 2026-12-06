<?php

declare(strict_types=1);

namespace Clube\Kernel\Audit;

/**
 * Evento: um acesso aconteceu. Carrega os dados que a auditoria guarda
 * (quem, o quê, de onde). Imutável.
 */
final readonly class AccessOccurred
{
    public function __construct(
        public string $metodo,
        public string $caminho,
        public int $status,
        public string $usuario,
        public string $ip,
        public string $navegador,
        public ?int $usuarioId = null,
    ) {
    }
}
