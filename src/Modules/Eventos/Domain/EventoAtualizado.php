<?php

declare(strict_types=1);

namespace Clube\Modules\Eventos\Domain;

use Clube\Kernel\Events\DomainEvent;
use Clube\Kernel\Events\Fato;

/**
 * Evento de domínio: um evento foi alterado (inclui mudança de situação, como
 * publicar ou cancelar). Auditado automaticamente.
 */
final readonly class EventoAtualizado implements DomainEvent
{
    /**
     * @param array<string,?string> $antes
     * @param array<string,?string> $depois
     */
    public function __construct(
        public int $eventoId,
        public string $titulo,
        public string $situacao,
        public array $antes,
        public array $depois,
    ) {
    }

    public function descricaoAuditoria(): string
    {
        return sprintf('Evento "%s" foi alterado (situação: %s).', $this->titulo, $this->situacao);
    }

    public function fato(): Fato
    {
        return Fato::sobre('Alterou', 'Evento', $this->eventoId, $this->titulo, '/gestao/eventos/' . $this->eventoId)->mudando($this->antes, $this->depois);
    }
}
