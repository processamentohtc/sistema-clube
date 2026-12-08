<?php

declare(strict_types=1);

namespace Clube\Modules\Inscricoes\Domain;

use Clube\Kernel\Events\DomainEvent;
use Clube\Kernel\Events\Fato;

/**
 * Evento de domínio: uma inscrição foi realizada. Auditado automaticamente
 * (dado pessoal + operação — doc 15 §5).
 */
final readonly class InscricaoRealizada implements DomainEvent
{
    public function __construct(
        public int $inscricaoId,
        public int $eventoId,
        public string $eventoTitulo,
        public string $situacao,
    ) {
    }

    public function descricaoAuditoria(): string
    {
        return sprintf(
            'Inscrição no evento "%s" foi realizada (situação: %s).',
            $this->eventoTitulo,
            $this->situacao,
        );
    }

    public function fato(): Fato
    {
        return Fato::sobre('Inscreveu', 'Inscrição', $this->inscricaoId, $this->eventoTitulo, '/gestao/eventos/' . $this->eventoId . '/inscricoes');
    }
}
