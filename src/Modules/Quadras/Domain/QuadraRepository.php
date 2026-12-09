<?php

declare(strict_types=1);

namespace Clube\Modules\Quadras\Domain;

use Clube\Shared\Pagina;

/**
 * O que o sistema precisa guardar e achar sobre quadras. Excluídas não aparecem.
 */
interface QuadraRepository
{
    /**
     * @return int o id, novo ou já existente
     */
    public function salvar(Quadra $quadra): int;

    public function porId(int $id): ?Quadra;

    /**
     * Todas, em ordem alfabética: para montar a agenda.
     *
     * @return list<Quadra>
     */
    public function todas(): array;

    /**
     * Em ordem alfabética.
     *
     * @param string $termo parte do nome; vazio traz todas
     * @return Pagina<Quadra>
     */
    public function procurar(string $termo, int $pagina): Pagina;

    /**
     * Compara sem diferenciar acentos nem maiúsculas.
     *
     * @param int|null $exceto a própria, ao editar
     */
    public function nomeEmUso(string $nome, ?int $exceto = null): bool;

    /**
     * O dado é preservado, para o histórico e a auditoria.
     */
    public function excluir(int $id): void;
}
