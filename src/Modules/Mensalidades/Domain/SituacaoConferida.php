<?php

declare(strict_types=1);

namespace Clube\Modules\Mensalidades\Domain;

/**
 * A cópia que guardamos da situação de um associado, com a hora em que foi perguntada.
 */
final readonly class SituacaoConferida
{
    private const int HORAS_DE_VALIDADE = 24;

    public function __construct(
        public int $associadoId,
        public SituacaoDasMensalidades $situacao,
        public \DateTimeImmutable $conferidaEm,
        public ?\DateTimeImmutable $emAbertoDesde = null,
    ) {
    }

    /**
     * Velha demais para ser mostrada sem um aviso?
     */
    public function desatualizada(\DateTimeImmutable $agora): bool
    {
        return $this->conferidaEm < $agora->modify('-' . self::HORAS_DE_VALIDADE . ' hours');
    }
}
