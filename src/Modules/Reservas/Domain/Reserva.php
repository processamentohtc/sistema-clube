<?php

declare(strict_types=1);

namespace Clube\Modules\Reservas\Domain;

/**
 * Uma quadra ocupada de um horário a outro: por um associado ou bloqueada pela equipe
 * (aula, torneio, manutenção). Horários na hora do clube.
 *
 * Cada meia hora ocupada vira uma linha com valor único no banco: duas reservas nunca
 * dividem a mesma quadra, nem com dois cliques no mesmo instante.
 */
final class Reserva
{
    public const int MOTIVO_MAXIMO = 120;

    public function __construct(
        private ?int $id,
        private readonly int $quadraId,
        private readonly \DateTimeImmutable $inicio,
        private readonly \DateTimeImmutable $fim,
        private readonly ?int $associadoId,
        private readonly ?string $motivo = null,
        private readonly bool $feitaPelaEquipe = false,
        private readonly ?\DateTimeImmutable $canceladaEm = null,
    ) {
        if ($fim <= $inicio) {
            throw new \DomainException('O fim precisa ser depois do início.');
        }
        foreach ([$inicio, $fim] as $momento) {
            if ((int) $momento->format('i') % 30 !== 0 || $momento->format('s') !== '00') {
                throw new \DomainException('Reservas começam e terminam em horas cheias ou meias horas.');
            }
        }
        if ($associadoId === null && trim((string) $motivo) === '') {
            throw new \DomainException('Diga por que o horário fica bloqueado. Ex.: aula, torneio, manutenção.');
        }
        if ($motivo !== null && mb_strlen($motivo) > self::MOTIVO_MAXIMO) {
            throw new \DomainException('O motivo é comprido demais.');
        }
    }

    public static function bloqueio(int $quadraId, \DateTimeImmutable $inicio, \DateTimeImmutable $fim, string $motivo): self
    {
        return new self(null, $quadraId, $inicio, $fim, null, trim($motivo), true);
    }

    public function id(): ?int
    {
        return $this->id;
    }

    public function defineId(int $id): void
    {
        $this->id ??= $id;
    }

    public function quadraId(): int
    {
        return $this->quadraId;
    }

    public function inicio(): \DateTimeImmutable
    {
        return $this->inicio;
    }

    public function fim(): \DateTimeImmutable
    {
        return $this->fim;
    }

    public function associadoId(): ?int
    {
        return $this->associadoId;
    }

    /**
     * Só de bloqueios: por que o horário não está disponível.
     */
    public function motivo(): ?string
    {
        return $this->motivo;
    }

    public function ehBloqueio(): bool
    {
        return $this->associadoId === null;
    }

    public function feitaPelaEquipe(): bool
    {
        return $this->feitaPelaEquipe;
    }

    public function canceladaEm(): ?\DateTimeImmutable
    {
        return $this->canceladaEm;
    }

    public function estaAtiva(): bool
    {
        return $this->canceladaEm === null;
    }

    public function pertenceA(int $associadoId): bool
    {
        return $this->associadoId === $associadoId;
    }

    public function jaComecou(\DateTimeImmutable $agora): bool
    {
        return $agora >= $this->inicio;
    }

    public function jaTerminou(\DateTimeImmutable $agora): bool
    {
        return $agora >= $this->fim;
    }

    public function ocupa(\DateTimeImmutable $de, \DateTimeImmutable $ate): bool
    {
        return $this->inicio < $ate && $de < $this->fim;
    }

    /**
     * Cada meia hora ocupada, pelo início.
     *
     * @return list<\DateTimeImmutable>
     */
    public function meiasHoras(): array
    {
        $blocos = [];
        for ($bloco = $this->inicio; $bloco < $this->fim; $bloco = $bloco->modify('+30 minutes')) {
            $blocos[] = $bloco;
        }

        return $blocos;
    }
}
