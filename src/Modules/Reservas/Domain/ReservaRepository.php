<?php

declare(strict_types=1);

namespace Clube\Modules\Reservas\Domain;

interface ReservaRepository
{
    /**
     * Grava a reserva nova e ocupa cada meia hora dela, tudo ou nada.
     *
     * @throws HorarioOcupado se outra reserva ocupa alguma dessas meias horas
     */
    public function reservar(Reserva $reserva): int;

    public function porId(int $id): ?Reserva;

    /**
     * Libera as meias horas e marca o cancelamento. Falso se já estava cancelada.
     */
    public function cancelar(int $id): bool;

    /**
     * As ativas que ocupam algum momento entre $de e $ate, em todas as quadras ou em uma.
     *
     * @return list<Reserva> por início
     */
    public function ativasEntre(\DateTimeImmutable $de, \DateTimeImmutable $ate, ?int $quadraId = null): array;

    /**
     * As ativas de um associado que ainda não terminaram.
     *
     * @return list<Reserva> por início
     */
    public function proximasDoAssociado(int $associadoId, \DateTimeImmutable $agora): array;

    /**
     * Todas de um associado, as mais novas primeiro: para a cópia dos dados dele.
     *
     * @return list<Reserva>
     */
    public function doAssociado(int $associadoId): array;

    /**
     * As ativas de uma quadra que ainda não terminaram.
     *
     * @return list<Reserva>
     */
    public function proximasDaQuadra(int $quadraId, \DateTimeImmutable $agora): array;
}
