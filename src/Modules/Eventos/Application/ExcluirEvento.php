<?php

declare(strict_types=1);

namespace Clube\Modules\Eventos\Application;

use Clube\Kernel\Events\EventDispatcher;
use Clube\Modules\Eventos\Domain\EventoExcluido;
use Clube\Modules\Eventos\Domain\EventoRepository;

/**
 * Caso de uso: excluir um evento (exclusão LÓGICA — preserva histórico e
 * auditoria). Anuncia o fato.
 */
final class ExcluirEvento
{
    public function __construct(
        private readonly EventoRepository $eventos,
        private readonly EventDispatcher $events,
    ) {
    }

    public function executar(int $id): void
    {
        $evento = $this->eventos->porId($id);
        if ($evento === null) {
            throw new \DomainException('Evento não encontrado.');
        }

        $this->eventos->excluir($id);

        $this->events->dispatch(new EventoExcluido($id, $evento->titulo()));
    }
}
