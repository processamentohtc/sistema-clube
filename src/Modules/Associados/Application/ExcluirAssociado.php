<?php

declare(strict_types=1);

namespace Clube\Modules\Associados\Application;

use Clube\Kernel\Events\EventDispatcher;
use Clube\Modules\Associados\Domain\AssociadoExcluido;
use Clube\Modules\Associados\Domain\AssociadoRepository;

/**
 * Caso de uso: excluir um associado. A exclusão é LÓGICA — o dado é preservado
 * (histórico, dependentes e trilha de auditoria), apenas deixa de ser listado.
 */
final class ExcluirAssociado
{
    public function __construct(
        private readonly AssociadoRepository $associados,
        private readonly EventDispatcher $events,
    ) {
    }

    public function executar(int $id): void
    {
        $associado = $this->associados->porId($id);
        if ($associado === null) {
            throw new \DomainException('Associado não encontrado.');
        }

        $this->associados->excluir($id);

        $this->events->dispatch(
            new AssociadoExcluido($id, $associado->nome(), $associado->cpf()->valor())
        );
    }
}
