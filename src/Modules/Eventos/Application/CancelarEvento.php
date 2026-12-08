<?php

declare(strict_types=1);

namespace Clube\Modules\Eventos\Application;

use Clube\Kernel\Events\EventDispatcher;
use Clube\Modules\Eventos\Domain\EventoCancelado;
use Clube\Modules\Eventos\Domain\EventoRepository;
use Clube\Modules\Eventos\Domain\SituacaoEvento;
use Clube\Shared\Justificativa;

/**
 * Caso de uso: cancelar um evento, com o motivo. Ele sai da divulgação e para de receber
 * inscrições e pagamentos. As inscrições feitas continuam registradas.
 */
final class CancelarEvento
{
    public function __construct(
        private readonly EventoRepository $eventos,
        private readonly EventDispatcher $events,
    ) {
    }

    public function executar(int $id, string $justificativa): void
    {
        $motivo = new Justificativa($justificativa);
        $evento = $this->eventos->porId($id) ?? throw new \DomainException('Evento não encontrado.');
        if ($evento->situacao() === SituacaoEvento::Cancelado) {
            throw new \DomainException('Este evento já está cancelado.');
        }

        $this->eventos->salvar($evento->cancelado());
        $this->events->dispatch(new EventoCancelado($id, $evento->titulo(), $evento->situacao()->rotulo(), $motivo->valor));
    }
}
