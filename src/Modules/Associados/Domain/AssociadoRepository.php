<?php

declare(strict_types=1);

namespace Clube\Modules\Associados\Domain;

use Clube\Shared\Pagina;

/**
 * Contrato de persistência do agregado Associado. A implementação (PDO) vive
 * na Infrastructure; o domínio não sabe de banco.
 */
interface AssociadoRepository
{
    public function salvar(Associado $associado): int;

    public function porId(int $id): ?Associado;

    /**
     * Sem os dependentes.
     *
     * @param list<int> $ids
     * @return array<int,Associado> id => associado; os excluídos não vêm
     */
    public function porIds(array $ids): array;

    /**
     * @return list<Associado>
     */
    public function todos(): array;

    /**
     * Por nome, CPF, telefone, e-mail ou nome de um dependente. Em ordem alfabética.
     *
     * @return Pagina<Associado>
     */
    public function procurar(string $termo, ?SituacaoAssociado $situacao, int $pagina): Pagina;

    /**
     * Marca o associado como excluído (exclusão lógica): o dado é preservado.
     */
    public function excluir(int $id): void;

    /**
     * @param int|null $ignorarId id a desconsiderar (o próprio, ao editar).
     */
    public function existeCpf(string $cpf, ?int $ignorarId = null): bool;
}
