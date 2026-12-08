<?php

declare(strict_types=1);

namespace Clube\Modules\Inscricoes\Domain;

/**
 * Contrato de persistência do agregado Inscrição. A implementação (PDO) vive na
 * Infrastructure; o domínio não sabe de banco.
 */
interface InscricaoRepository
{
    public function salvar(Inscricao $inscricao): int;

    public function porId(int $id): ?Inscricao;

    /**
     * Inscrição de convidado pelo código do comprovante.
     */
    public function porCodigo(string $codigo): ?Inscricao;

    /**
     * Confirma a inscrição SOMENTE se estiver pendente (taxa paga). Devolve se
     * confirmou — cancelada, em espera ou já confirmada não muda.
     */
    public function confirmarPendente(int $id): bool;

    /**
     * O mesmo, por decisão da equipe: registra quando.
     */
    public function confirmarPelaEquipe(int $id): bool;

    /**
     * Tira da lista de espera, SOMENTE se ainda estiver nela. Devolve se tirou.
     */
    public function tirarDaEspera(int $id, SituacaoInscricao $para): bool;

    /**
     * @return array<string,int> situação => quantas
     */
    public function contarPorSituacao(int $eventoId): array;

    /**
     * Inscrições de um associado (mais recentes primeiro).
     *
     * @return list<Inscricao>
     */
    public function doAssociado(int $associadoId): array;

    /**
     * Inscrições de um evento.
     *
     * @return list<Inscricao>
     */
    public function doEvento(int $eventoId): array;

    /**
     * O associado já tem uma inscrição ATIVA (não cancelada) neste evento?
     */
    public function existeAtivaDoAssociado(int $eventoId, int $associadoId): bool;

    /**
     * Quantas inscrições ATIVAS o evento tem (para controle de vagas).
     */
    public function contarAtivasDoEvento(int $eventoId): int;

    /**
     * Marca a inscrição como cancelada (preserva o registro).
     */
    public function cancelar(int $id): void;
}
