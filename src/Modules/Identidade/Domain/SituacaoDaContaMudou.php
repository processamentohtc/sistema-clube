<?php

declare(strict_types=1);

namespace Clube\Modules\Identidade\Domain;

use Clube\Kernel\Events\DomainEvent;

/**
 * Fato: uma conta foi desativada ou voltou a valer.
 */
final readonly class SituacaoDaContaMudou implements DomainEvent
{
    public function __construct(
        public string $nome,
        public bool $ativa,
        public ?string $motivo = null,
    ) {
    }

    public function descricaoAuditoria(): string
    {
        return sprintf(
            'Conta de %s foi %s.%s',
            $this->nome,
            $this->ativa ? 'reativada' : 'desativada, e as sessões abertas foram encerradas',
            $this->motivo === null ? '' : ' Motivo: ' . $this->motivo . '.',
        );
    }
}
