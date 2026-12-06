<?php

declare(strict_types=1);

namespace Clube\Modules\Associados\Domain;

use Clube\Kernel\Events\DomainEvent;

/**
 * Evento de domínio: um associado foi excluído (exclusão LÓGICA — o dado é
 * preservado, apenas deixa de aparecer). A auditoria o registra automaticamente.
 */
final readonly class AssociadoExcluido implements DomainEvent
{
    public function __construct(
        public int $associadoId,
        public string $nome,
        public string $cpf,
    ) {
    }

    public function descricaoAuditoria(): string
    {
        return sprintf(
            'Associado %s (CPF %s) foi excluído (exclusão lógica — histórico preservado).',
            $this->nome,
            $this->cpf,
        );
    }
}
