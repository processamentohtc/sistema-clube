<?php

declare(strict_types=1);

namespace Clube\Modules\Associados\Domain;

use Clube\Kernel\Events\DomainEvent;

/**
 * Evento de domínio: um associado foi cadastrado. A auditoria o registra
 * automaticamente (via DomainEvent).
 */
final readonly class AssociadoCadastrado implements DomainEvent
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
            'Associado %s (CPF %s) foi cadastrado.',
            $this->nome,
            $this->cpf,
        );
    }
}
