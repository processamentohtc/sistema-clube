<?php

declare(strict_types=1);

namespace Clube\Modules\Identidade\Domain;

use Clube\Kernel\Events\DomainEvent;
use Clube\Kernel\Events\Fato;

/**
 * Fato: uma conta foi desativada ou voltou a valer.
 */
final readonly class SituacaoDaContaMudou implements DomainEvent
{
    public function __construct(
        public int $usuarioId,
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

    public function fato(): Fato
    {
        return Fato::sobre($this->ativa ? 'Reativou conta' : 'Desativou conta', 'Usuário', $this->usuarioId, $this->nome, '/gestao/usuarios/' . $this->usuarioId)
            ->porque($this->motivo)
            ->sensivel();
    }
}
