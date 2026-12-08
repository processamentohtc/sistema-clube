<?php

declare(strict_types=1);

namespace Clube\Modules\Setores\Application;

use Clube\Kernel\Events\EventDispatcher;
use Clube\Modules\Setores\Domain\Setor;
use Clube\Modules\Setores\Domain\SetorAlterado;
use Clube\Modules\Setores\Domain\SetorCadastrado;
use Clube\Modules\Setores\Domain\SetorRepository;

/**
 * Caso de uso: cadastrar ou alterar um setor.
 */
final class SalvarSetor
{
    public function __construct(
        private readonly SetorRepository $setores,
        private readonly EventDispatcher $events,
    ) {
    }

    /**
     * @param int|null $id nulo para cadastrar
     * @return int o id
     */
    public function executar(?int $id, string $nome): int
    {
        $antes = $id === null ? null : $this->setores->porId($id);
        if ($id !== null && $antes === null) {
            throw new \DomainException('Não encontramos este setor.');
        }

        $setor = new Setor($id, $nome);
        if ($this->setores->nomeEmUso($setor->nome(), $id)) {
            throw new \DomainException('Já existe um setor com este nome.');
        }

        $salvo = $this->setores->salvar($setor);
        if ($antes === null) {
            $this->events->dispatch(new SetorCadastrado($salvo, $setor->nome()));
        } elseif ($antes->paraAuditoria() !== $setor->paraAuditoria()) {
            $this->events->dispatch(new SetorAlterado($salvo, $setor->nome(), $antes->paraAuditoria(), $setor->paraAuditoria()));
        }

        return $salvo;
    }
}
