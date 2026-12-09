<?php

declare(strict_types=1);

namespace Clube\Modules\Quadras\Application;

use Clube\Kernel\Events\EventDispatcher;
use Clube\Modules\Quadras\Domain\HoraDoDia;
use Clube\Modules\Quadras\Domain\Quadra;
use Clube\Modules\Quadras\Domain\QuadraAlterada;
use Clube\Modules\Quadras\Domain\QuadraCadastrada;
use Clube\Modules\Quadras\Domain\QuadraRepository;

/**
 * Caso de uso: cadastrar ou alterar uma quadra.
 */
final class SalvarQuadra
{
    public function __construct(
        private readonly QuadraRepository $quadras,
        private readonly EventDispatcher $events,
    ) {
    }

    /**
     * @param int|null $id nulo para cadastrar
     * @return int o id
     */
    public function executar(?int $id, DadosDaQuadra $dados): int
    {
        $antes = $id === null ? null : $this->quadras->porId($id);
        if ($id !== null && $antes === null) {
            throw new \DomainException('Não encontramos esta quadra.');
        }

        try {
            $quadra = new Quadra(
                $id,
                $dados->nome,
                HoraDoDia::deTexto($dados->abre),
                HoraDoDia::deTexto($dados->fecha),
                $dados->duracao,
                $dados->aceitaReservas,
                $dados->descricao,
            );
        } catch (\InvalidArgumentException $e) {
            throw new \DomainException($e->getMessage(), 0, $e);
        }
        if ($this->quadras->nomeEmUso($quadra->nome(), $id)) {
            throw new \DomainException('Já existe uma quadra com este nome.');
        }

        $salvo = $this->quadras->salvar($quadra);
        if ($antes === null) {
            $this->events->dispatch(new QuadraCadastrada($salvo, $quadra->nome()));
        } elseif ($antes->paraAuditoria() !== $quadra->paraAuditoria()) {
            $this->events->dispatch(new QuadraAlterada($salvo, $quadra->nome(), $antes->paraAuditoria(), $quadra->paraAuditoria()));
        }

        return $salvo;
    }
}
