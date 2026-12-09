<?php

declare(strict_types=1);

namespace Clube\Modules\Quadras\Application;

use Clube\Kernel\Events\EventDispatcher;
use Clube\Modules\Quadras\Domain\QuadraExcluida;
use Clube\Modules\Quadras\Domain\QuadraRepository;

/**
 * Caso de uso: excluir uma quadra, preservando o histórico.
 */
final class ExcluirQuadra
{
    public function __construct(
        private readonly QuadraRepository $quadras,
        private readonly EventDispatcher $events,
    ) {
    }

    public function executar(int $id): void
    {
        $quadra = $this->quadras->porId($id);
        if ($quadra === null) {
            throw new \DomainException('Não encontramos esta quadra.');
        }

        $this->quadras->excluir($id);
        $this->events->dispatch(new QuadraExcluida($id, $quadra->nome()));
    }
}
