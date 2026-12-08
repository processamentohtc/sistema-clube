<?php

declare(strict_types=1);

namespace Clube\Modules\Associados\Domain;

use Clube\Kernel\Events\DomainEvent;
use Clube\Kernel\Events\Fato;

/**
 * Evento de domínio: um associado foi cadastrado. A auditoria o registra
 * automaticamente (via DomainEvent).
 */
final readonly class AssociadoCadastrado implements DomainEvent
{
    public function __construct(
        public int $associadoId,
        public string $nome,
        public string $cpf, // mascarado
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

    public function fato(): Fato
    {
        return Fato::sobre('Cadastrou', 'Associado', $this->associadoId, $this->nome, '/associados/' . $this->associadoId);
    }
}
