<?php

declare(strict_types=1);

namespace Clube\Modules\Setores\Domain;

use Clube\Shared\Pagina;

/**
 * O que o sistema precisa guardar e achar sobre setores. Excluídos não aparecem.
 */
interface SetorRepository
{
    /**
     * @return int o id, novo ou já existente
     */
    public function salvar(Setor $setor): int;

    public function porId(int $id): ?Setor;

    /**
     * Em ordem alfabética.
     *
     * @param string $termo parte do nome; vazio traz todos
     * @return Pagina<Setor>
     */
    public function procurar(string $termo, int $pagina): Pagina;

    /**
     * Compara sem diferenciar acentos nem maiúsculas.
     *
     * @param int|null $exceto o próprio, ao editar
     */
    public function nomeEmUso(string $nome, ?int $exceto = null): bool;

    /**
     * O dado é preservado, para o histórico e a auditoria.
     */
    public function excluir(int $id): void;
}
