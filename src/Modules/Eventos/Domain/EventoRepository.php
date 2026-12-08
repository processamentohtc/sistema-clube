<?php

declare(strict_types=1);

namespace Clube\Modules\Eventos\Domain;

use Clube\Shared\Pagina;

/**
 * Contrato de persistência do agregado Evento. A implementação (PDO) vive na
 * Infrastructure; o domínio não sabe de banco.
 */
interface EventoRepository
{
    public function salvar(Evento $evento): int;

    public function porId(int $id): ?Evento;

    /**
     * Resolve um evento pelo token do link público de convite (ou null).
     */
    public function porToken(string $token): ?Evento;

    /**
     * Define (ou limpa, com null) o token do link de convite do evento. Fora do
     * salvar() para que editar o evento nunca apague o link já compartilhado.
     */
    public function definirTokenConvite(int $eventoId, ?string $token): void;

    /**
     * Todos os eventos não-excluídos (visão interna de gestão).
     *
     * @return list<Evento>
     */
    public function todos(): array;

    /**
     * Pelo título ou pelo local.
     *
     * @param \DateTimeImmutable $agora separa os próximos dos anteriores
     * @return Pagina<Evento>
     */
    public function procurar(string $termo, PeriodoDeEventos $periodo, \DateTimeImmutable $agora, int $pagina): Pagina;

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
