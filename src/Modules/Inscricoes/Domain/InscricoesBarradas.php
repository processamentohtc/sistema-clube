<?php

declare(strict_types=1);

namespace Clube\Modules\Inscricoes\Domain;

/**
 * Registro de convidados barrados pelo limite de inscrições da mesma rede. Serve
 * para a equipe perceber quando o limite atrapalha um evento de verdade.
 */
interface InscricoesBarradas
{
    /**
     * Soma uma tentativa barrada. Depois de um dia sem nenhuma, a contagem recomeça.
     */
    public function registrar(int $eventoId): void;

    /**
     * Eventos com tentativas barradas nas últimas 24 horas.
     *
     * @return list<array{eventoId:int, vezes:int, ultimaEm:\DateTimeImmutable}>
     */
    public function recentes(): array;
}
