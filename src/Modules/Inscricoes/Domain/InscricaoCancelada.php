<?php

declare(strict_types=1);

namespace Clube\Modules\Inscricoes\Domain;

use Clube\Kernel\Events\DomainEvent;
use Clube\Kernel\Events\Fato;

/**
 * Evento de domínio: uma inscrição foi cancelada. Auditado automaticamente
 * (cancelamentos são sensíveis — doc 15 §5).
 */
final readonly class InscricaoCancelada implements DomainEvent
{
    public function __construct(
        public int $inscricaoId,
        public int $eventoId,
        public string $eventoTitulo,
        public ?string $pessoa = null,
        public ?string $justificativa = null,
    ) {
    }

    public function descricaoAuditoria(): string
    {
        return $this->pessoa === null
            ? sprintf('Inscrição no evento "%s" foi cancelada.', $this->eventoTitulo)
            : sprintf('Inscrição de %s no evento "%s" foi cancelada pela equipe.', $this->pessoa, $this->eventoTitulo);
    }

    public function fato(): Fato
    {
        $fato = Fato::sobre('Cancelou', 'Inscrição', $this->inscricaoId, $this->eventoTitulo, '/gestao/eventos/inscricao/' . $this->inscricaoId)->sensivel();

        return $this->justificativa === null ? $fato : $fato->porque($this->justificativa);
    }
}
