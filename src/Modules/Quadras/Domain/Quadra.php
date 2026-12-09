<?php

declare(strict_types=1);

namespace Clube\Modules\Quadras\Domain;

/**
 * Uma quadra e o seu horário. As regras que valem sempre ficam aqui: não existe quadra sem
 * nome, que feche antes de abrir ou em que nenhuma reserva caiba.
 *
 * Cada reserva ocupa a duração inteira. Os horários começam quando a quadra abre e seguem
 * de duração em duração; o último termina até a hora de fechar.
 */
final class Quadra
{
    public const int NOME_MAXIMO = 120;
    public const int DESCRICAO_MAXIMA = 150;
    /** Minutos de cada reserva. Múltiplos da meia hora: é assim que o sistema impede dois na mesma quadra. */
    public const array DURACOES = [30, 60, 90, 120];

    public function __construct(
        private readonly ?int $id,
        private string $nome,
        private readonly HoraDoDia $abre,
        private readonly HoraDoDia $fecha,
        private readonly int $duracao,
        private readonly bool $aceitaReservas = true,
        private ?string $descricao = null,
    ) {
        $this->nome = trim($nome);
        if ($this->nome === '') {
            throw new \DomainException('Informe o nome da quadra.');
        }
        if (mb_strlen($this->nome) > self::NOME_MAXIMO) {
            throw new \DomainException('O nome da quadra é comprido demais.');
        }
        $this->descricao = trim((string) $descricao) === '' ? null : trim((string) $descricao);
        if ($this->descricao !== null && mb_strlen($this->descricao) > self::DESCRICAO_MAXIMA) {
            throw new \DomainException('A descrição da quadra é comprida demais.');
        }
        if (!in_array($duracao, self::DURACOES, true)) {
            throw new \DomainException('Escolha a duração de cada reserva: 30 minutos, 1 hora, 1 hora e meia ou 2 horas.');
        }
        if ($fecha->minutos <= $abre->minutos) {
            throw new \DomainException('A quadra precisa fechar depois de abrir.');
        }
        if ($fecha->minutos - $abre->minutos < $duracao) {
            throw new \DomainException('Entre abrir e fechar não cabe nenhuma reserva com esta duração.');
        }
    }

    public function id(): ?int
    {
        return $this->id;
    }

    public function nome(): string
    {
        return $this->nome;
    }

    public function descricao(): ?string
    {
        return $this->descricao;
    }

    public function abre(): HoraDoDia
    {
        return $this->abre;
    }

    public function fecha(): HoraDoDia
    {
        return $this->fecha;
    }

    /**
     * Minutos de cada reserva.
     */
    public function duracao(): int
    {
        return $this->duracao;
    }

    /**
     * Falso enquanto está em reforma, por exemplo. As reservas já feitas continuam.
     */
    public function aceitaReservas(): bool
    {
        return $this->aceitaReservas;
    }

    /**
     * "1 hora e meia".
     */
    public function cadaReserva(): string
    {
        return self::duracaoPorExtenso($this->duracao);
    }

    /**
     * Quando cada reserva pode começar.
     *
     * @return list<HoraDoDia>
     */
    public function horarios(): array
    {
        $horarios = [];
        for ($inicio = $this->abre->minutos; $inicio + $this->duracao <= $this->fecha->minutos; $inicio += $this->duracao) {
            $horarios[] = HoraDoDia::deMinutos($inicio);
        }

        return $horarios;
    }

    public function comecaAs(HoraDoDia $hora): bool
    {
        $desde = $hora->minutos - $this->abre->minutos;

        return $desde >= 0 && $desde % $this->duracao === 0 && $hora->minutos + $this->duracao <= $this->fecha->minutos;
    }

    /**
     * "1 hora", "1 hora e meia", "30 minutos".
     */
    public static function duracaoPorExtenso(int $minutos): string
    {
        return match ($minutos) {
            30 => '30 minutos',
            60 => '1 hora',
            90 => '1 hora e meia',
            120 => '2 horas',
            default => $minutos . ' minutos',
        };
    }

    /**
     * Todos os campos, como as pessoas leem. A auditoria compara o antes e o depois.
     *
     * @return array<string,?string>
     */
    public function paraAuditoria(): array
    {
        return [
            'Nome' => $this->nome,
            'Descrição' => $this->descricao,
            'Abre às' => $this->abre->rotulo(),
            'Fecha às' => $this->fecha->rotulo(),
            'Cada reserva' => self::duracaoPorExtenso($this->duracao),
            'Recebe reservas' => $this->aceitaReservas ? 'Sim' : 'Não',
        ];
    }
}
