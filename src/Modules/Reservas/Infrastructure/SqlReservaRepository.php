<?php

declare(strict_types=1);

namespace Clube\Modules\Reservas\Infrastructure;

use Clube\Kernel\Database\Carimbo;
use Clube\Kernel\Database\Connection;
use Clube\Modules\Reservas\Domain\HorarioOcupado;
use Clube\Modules\Reservas\Domain\Reserva;
use Clube\Modules\Reservas\Domain\ReservaRepository;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Psr\Clock\ClockInterface;

final class SqlReservaRepository implements ReservaRepository
{
    private const string HORA_DO_CLUBE = 'Y-m-d H:i:s';

    public function __construct(
        private readonly Connection $connection,
        private readonly ClockInterface $relogio,
    ) {
    }

    public function reservar(Reserva $reserva): int
    {
        $db = $this->connection->db();

        try {
            return $db->transactional(function () use ($db, $reserva): int {
                $db->insert('reservas', [
                    'quadra_id' => $reserva->quadraId(),
                    'associado_id' => $reserva->associadoId(),
                    'inicio_em' => $reserva->inicio()->format(self::HORA_DO_CLUBE),
                    'fim_em' => $reserva->fim()->format(self::HORA_DO_CLUBE),
                    'motivo' => $reserva->motivo(),
                    'feita_pela_equipe' => $reserva->feitaPelaEquipe() ? 1 : 0,
                    'criado_em' => Carimbo::gravar($this->relogio->now()),
                ]);
                $id = (int) $db->lastInsertId();
                foreach ($reserva->meiasHoras() as $meiaHora) {
                    $db->insert('reservas_ocupacao', [
                        'reserva_id' => $id,
                        'quadra_id' => $reserva->quadraId(),
                        'meia_hora' => $meiaHora->format(self::HORA_DO_CLUBE),
                    ]);
                }
                $reserva->defineId($id);

                return $id;
            });
        } catch (UniqueConstraintViolationException) {
            throw new HorarioOcupado();
        }
    }

    public function porId(int $id): ?Reserva
    {
        $linha = $this->connection->db()->fetchAssociative('SELECT * FROM reservas WHERE id = ?', [$id]);

        return $linha === false ? null : $this->montar($linha);
    }

    public function cancelar(int $id): bool
    {
        $db = $this->connection->db();

        return $db->transactional(function () use ($db, $id): bool {
            $mudou = $db->executeStatement(
                'UPDATE reservas SET cancelado_em = ? WHERE id = ? AND cancelado_em IS NULL',
                [Carimbo::gravar($this->relogio->now()), $id],
            ) > 0;
            $db->executeStatement('DELETE FROM reservas_ocupacao WHERE reserva_id = ?', [$id]);

            return $mudou;
        });
    }

    public function ativasEntre(\DateTimeImmutable $de, \DateTimeImmutable $ate, ?int $quadraId = null): array
    {
        $sql = 'SELECT * FROM reservas WHERE cancelado_em IS NULL AND inicio_em < ? AND fim_em > ?';
        $valores = [$ate->format(self::HORA_DO_CLUBE), $de->format(self::HORA_DO_CLUBE)];
        if ($quadraId !== null) {
            $sql .= ' AND quadra_id = ?';
            $valores[] = $quadraId;
        }

        return $this->varias($sql . ' ORDER BY inicio_em, quadra_id', $valores);
    }

    public function proximasDoAssociado(int $associadoId, \DateTimeImmutable $agora): array
    {
        return $this->varias(
            'SELECT * FROM reservas WHERE associado_id = ? AND cancelado_em IS NULL AND fim_em > ? ORDER BY inicio_em, id',
            [$associadoId, $agora->format(self::HORA_DO_CLUBE)],
        );
    }

    public function doAssociado(int $associadoId): array
    {
        return $this->varias('SELECT * FROM reservas WHERE associado_id = ? ORDER BY inicio_em DESC, id DESC', [$associadoId]);
    }

    public function proximasDaQuadra(int $quadraId, \DateTimeImmutable $agora): array
    {
        return $this->varias(
            'SELECT * FROM reservas WHERE quadra_id = ? AND cancelado_em IS NULL AND fim_em > ? ORDER BY inicio_em, id',
            [$quadraId, $agora->format(self::HORA_DO_CLUBE)],
        );
    }

    /**
     * @param list<mixed> $valores
     * @return list<Reserva>
     */
    private function varias(string $sql, array $valores): array
    {
        return array_map($this->montar(...), $this->connection->db()->fetchAllAssociative($sql, $valores));
    }

    /**
     * @param array<string,mixed> $linha
     */
    private function montar(array $linha): Reserva
    {
        return new Reserva(
            (int) $linha['id'],
            (int) $linha['quadra_id'],
            self::hora($linha['inicio_em']),
            self::hora($linha['fim_em']),
            $linha['associado_id'] === null ? null : (int) $linha['associado_id'],
            $linha['motivo'] === null ? null : (string) $linha['motivo'],
            (bool) $linha['feita_pela_equipe'],
            Carimbo::ler($linha['cancelado_em']),
        );
    }

    private static function hora(mixed $valor): \DateTimeImmutable
    {
        return new \DateTimeImmutable(substr((string) $valor, 0, 19));
    }
}
