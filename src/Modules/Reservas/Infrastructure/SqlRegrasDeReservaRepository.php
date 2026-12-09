<?php

declare(strict_types=1);

namespace Clube\Modules\Reservas\Infrastructure;

use Clube\Kernel\Database\Connection;
use Clube\Modules\Reservas\Domain\RegrasDeReserva;
use Clube\Modules\Reservas\Domain\RegrasDeReservaRepository;

/**
 * Uma linha só, criada com os valores iniciais na instalação.
 */
final class SqlRegrasDeReservaRepository implements RegrasDeReservaRepository
{
    public function __construct(private readonly Connection $connection)
    {
    }

    public function atuais(): RegrasDeReserva
    {
        $linha = $this->connection->db()->fetchAssociative('SELECT * FROM reservas_regras WHERE id = 1');
        if ($linha === false) {
            return new RegrasDeReserva();
        }

        return new RegrasDeReserva(
            (int) $linha['dias_de_antecedencia'],
            (int) $linha['reservas_por_associado'],
            (int) $linha['cancelar_ate_horas'],
        );
    }

    public function salvar(RegrasDeReserva $regras): void
    {
        $colunas = [
            'dias_de_antecedencia' => $regras->diasDeAntecedencia,
            'reservas_por_associado' => $regras->reservasPorAssociado,
            'cancelar_ate_horas' => $regras->cancelarAteHoras,
        ];
        $db = $this->connection->db();
        if ($db->update('reservas_regras', $colunas, ['id' => 1]) === 0 && $db->fetchOne('SELECT id FROM reservas_regras WHERE id = 1') === false) {
            $db->insert('reservas_regras', ['id' => 1] + $colunas);
        }
    }
}
