<?php

declare(strict_types=1);

namespace Clube\Kernel\Audit;

/**
 * Evento: um acesso aconteceu. Carrega os dados que a auditoria guarda
 * (quem, o quê, de onde). O módulo, a operação, a frase e o registro são os da rota. Imutável.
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
        public ?string $modulo = null,
        public string $operacao = 'Acesso',
        public ?string $frase = null,
        public string $origem = AuditContext::PESSOA,
        public ?string $registroTipo = null,
        public ?string $registroId = null,
    ) {
    }
}
