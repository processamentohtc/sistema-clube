<?php

declare(strict_types=1);

namespace Clube\Modules\Associados\Domain;

use Clube\Kernel\Events\DomainEvent;

/**
 * Evento de domínio: os dados de um associado foram alterados. A auditoria o
 * registra automaticamente (via DomainEvent).
 */
final readonly class AssociadoAtualizado implements DomainEvent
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
            'Associado %s (CPF %s) teve o cadastro alterado.',
            $this->nome,
            $this->cpf,
        );
    }
}
