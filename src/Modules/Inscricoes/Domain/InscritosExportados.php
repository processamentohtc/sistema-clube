<?php

declare(strict_types=1);

namespace Clube\Modules\Inscricoes\Domain;

use Clube\Kernel\Events\DomainEvent;
use Clube\Kernel\Events\Fato;

/**
 * Evento de domínio: alguém baixou a lista de inscritos, com nome e contato.
 */
final readonly class InscritosExportados implements DomainEvent
{
    public function __construct(
        public int $eventoId,
        public string $eventoTitulo,
        public int $quantos,
    ) {
    }

    public function descricaoAuditoria(): string
    {
        return sprintf('Planilha de inscritos do evento "%s" foi baixada (inscritos: %d).', $this->eventoTitulo, $this->quantos);
    }

    public function fato(): Fato
    {
        return Fato::sobre('Exportou', 'Evento', $this->eventoId, $this->eventoTitulo, '/gestao/eventos/' . $this->eventoId)->sensivel();
    }
}
