<?php

declare(strict_types=1);

namespace Clube\Modules\Mensalidades\Domain;

interface MensalidadesRepository
{
    public function de(int $associadoId): ?SituacaoConferida;

    /**
     * Guarda, a menos que a cópia já seja mais nova: respostas podem chegar fora de ordem.
     *
     * @return bool guardou?
     */
    public function guardar(SituacaoConferida $situacao): bool;

    /**
     * @return list<int> associados conferidos deste momento em diante
     */
    public function conferidosDesde(\DateTimeImmutable $momento): array;

    public function esquecer(int $associadoId): void;
}
