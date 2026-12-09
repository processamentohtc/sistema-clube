<?php

declare(strict_types=1);

namespace Clube\Modules\Reservas\Domain;

/**
 * O que o clube decide sobre as reservas dos associados. A equipe ajusta pela tela; valem
 * na hora, para as próximas reservas.
 */
final readonly class RegrasDeReserva
{
    public const array DIAS = [1, 60];
    public const array RESERVAS = [1, 20];
    public const array HORAS = [0, 72];

    /**
     * @param int $diasDeAntecedencia até quantos dias à frente se reserva (1 = hoje e amanhã)
     * @param int $reservasPorAssociado quantas reservas futuras cada associado pode ter ao mesmo tempo
     * @param int $cancelarAteHoras o associado cancela sozinho até estas horas antes; depois, só a secretaria
     */
    public function __construct(
        public int $diasDeAntecedencia = 7,
        public int $reservasPorAssociado = 2,
        public int $cancelarAteHoras = 2,
    ) {
        self::entre($diasDeAntecedencia, self::DIAS, 'Os dias de antecedência');
        self::entre($reservasPorAssociado, self::RESERVAS, 'As reservas por associado');
        self::entre($cancelarAteHoras, self::HORAS, 'As horas para cancelar');
    }

    /**
     * O último dia que já pode ser reservado.
     */
    public function ultimoDia(\DateTimeImmutable $hoje): \DateTimeImmutable
    {
        return $hoje->setTime(0, 0)->modify(sprintf('+%d days', $this->diasDeAntecedencia));
    }

    /**
     * Até quando o associado cancela sozinho uma reserva que começa em $inicio.
     */
    public function cancelaAte(\DateTimeImmutable $inicio): \DateTimeImmutable
    {
        return $inicio->modify(sprintf('-%d hours', $this->cancelarAteHoras));
    }

    /**
     * @return array<string,string>
     */
    public function paraAuditoria(): array
    {
        return [
            'Dias de antecedência' => (string) $this->diasDeAntecedencia,
            'Reservas por associado' => (string) $this->reservasPorAssociado,
            'Cancelar até (horas antes)' => (string) $this->cancelarAteHoras,
        ];
    }

    /**
     * @param array{int,int} $limites
     */
    private static function entre(int $valor, array $limites, string $nome): void
    {
        if ($valor < $limites[0] || $valor > $limites[1]) {
            throw new \DomainException(sprintf('%s precisam ficar entre %d e %d.', $nome, $limites[0], $limites[1]));
        }
    }
}
