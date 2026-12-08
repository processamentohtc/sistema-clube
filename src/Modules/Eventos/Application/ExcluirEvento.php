<?php

declare(strict_types=1);

namespace Clube\Modules\Eventos\Application;

use Clube\Kernel\Events\EventDispatcher;
use Clube\Modules\Eventos\Domain\EventoExcluido;
use Clube\Modules\Eventos\Domain\EventoRepository;
use Clube\Shared\Justificativa;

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

    /**
     * @param string $justificativa por que; fica na auditoria
     */
    public function executar(int $id, string $justificativa): void
    {
        $motivo = new Justificativa($justificativa);
        $evento = $this->eventos->porId($id);
        if ($evento === null) {
            throw new \DomainException('Evento não encontrado.');
        }

        $this->eventos->excluir($id);

        $this->events->dispatch(new EventoExcluido($id, $evento->titulo(), $motivo->valor));
    }
}
