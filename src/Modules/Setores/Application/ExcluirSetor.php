<?php

declare(strict_types=1);

namespace Clube\Modules\Setores\Application;

use Clube\Kernel\Events\EventDispatcher;
use Clube\Modules\Setores\Domain\SetorExcluido;
use Clube\Modules\Setores\Domain\SetorRepository;

/**
 * Caso de uso: excluir um setor, preservando o histórico.
 */
final class ExcluirSetor
{
    public function __construct(
        private readonly SetorRepository $setores,
        private readonly EventDispatcher $events,
    ) {
    }

    public function executar(int $id): void
    {
        $setor = $this->setores->porId($id);
        if ($setor === null) {
            throw new \DomainException('Não encontramos este setor.');
        }

        $this->setores->excluir($id);
        $this->events->dispatch(new SetorExcluido($id, $setor->nome()));
    }
}
