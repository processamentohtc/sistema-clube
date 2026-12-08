<?php

declare(strict_types=1);

namespace Clube\Modules\Associados\Domain;

use Clube\Kernel\Events\DomainEvent;
use Clube\Kernel\Events\Fato;

/**
 * Evento de domínio: os dados de um associado foram alterados. A auditoria o
 * registra automaticamente (via DomainEvent).
 */
final readonly class AssociadoAtualizado implements DomainEvent
{
    /**
     * @param array<string,?string> $antes
     * @param array<string,?string> $depois
     */
    public function __construct(
        public int $associadoId,
        public string $nome,
        public string $cpf, // mascarado
        public array $antes,
        public array $depois,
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

    public function fato(): Fato
    {
        return Fato::sobre('Alterou', 'Associado', $this->associadoId, $this->nome, '/associados/' . $this->associadoId)->mudando($this->antes, $this->depois);
    }
}
