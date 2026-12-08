<?php

declare(strict_types=1);

namespace Clube\Modules\Inscricoes\Domain;

use Clube\Kernel\Events\DomainEvent;
use Clube\Kernel\Events\Fato;

/**
 * Evento de domínio: uma inscrição pendente foi confirmada. Pela taxa paga online ou, com a
 * pessoa e a justificativa, pela equipe.
 */
final readonly class InscricaoConfirmada implements DomainEvent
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
            ? sprintf('Inscrição no evento "%s" foi confirmada.', $this->eventoTitulo)
            : sprintf('Inscrição de %s no evento "%s" foi confirmada pela equipe, sem pagamento online.', $this->pessoa, $this->eventoTitulo);
    }

    public function fato(): Fato
    {
        $fato = Fato::sobre('Confirmou', 'Inscrição', $this->inscricaoId, $this->eventoTitulo, '/gestao/eventos/inscricao/' . $this->inscricaoId);

        return $this->justificativa === null ? $fato : $fato->porque($this->justificativa)->sensivel();
    }
}
