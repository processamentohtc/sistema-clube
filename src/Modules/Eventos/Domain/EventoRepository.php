<?php

declare(strict_types=1);

namespace Clube\Modules\Eventos\Domain;

/**
 * Contrato de persistência do agregado Evento. A implementação (PDO) vive na
 * Infrastructure; o domínio não sabe de banco.
 */
interface EventoRepository
{
    public function salvar(Evento $evento): int;

    public function porId(int $id): ?Evento;

    /**
     * Todos os eventos não-excluídos (visão interna de gestão).
     *
     * @return list<Evento>
     */
    public function todos(): array;

    /**
     * Apenas os publicados (páginas públicas de divulgação), por data.
     *
     * @return list<Evento>
     */
    public function publicados(): array;

    /**
     * Exclusão lógica: o dado é preservado (histórico/auditoria).
     */
    public function excluir(int $id): void;
}
