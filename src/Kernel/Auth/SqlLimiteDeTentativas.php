<?php

declare(strict_types=1);

namespace Clube\Kernel\Auth;

use Clube\Kernel\Database\Connection;
use Clube\Kernel\Support\Relogio;
use Psr\Clock\ClockInterface;

final class SqlLimiteDeTentativas implements LimiteDeTentativas
{
    private const int GUARDAR_POR_SEGUNDOS = 86400;

    public function __construct(
        private readonly Connection $connection,
        private readonly ClockInterface $relogio = new Relogio(),
    ) {
    }

    public function tentar(string $chave, string $marca, int $limite, int $janelaSegundos): int
    {
        $db = $this->connection->db();
        $agora = $this->relogio->now()->getTimestamp();
        $inicio = $agora - $janelaSegundos;
        $hash = $this->hash($chave);

        // Grava ANTES de contar: de vários pedidos simultâneos, o último a contar
        // enxerga todos. Em qualquer banco, o limite nunca é ultrapassado.
        $db->insert('tentativas', ['marca' => $marca, 'chave' => $hash, 'ocorrida_em' => $agora]);
        $total = (int) $db->fetchOne(
            'SELECT COUNT(*) FROM tentativas WHERE chave = ? AND ocorrida_em > ?',
            [$hash, $inicio],
        );

        if ($total <= $limite) {
            $db->executeStatement(
                'DELETE FROM tentativas WHERE ocorrida_em < ?',
                [$agora - max($janelaSegundos, self::GUARDAR_POR_SEGUNDOS)],
            );

            return 0;
        }

        // Bloqueada: a tentativa não fica contada, para insistir não prolongar o bloqueio.
        $db->delete('tentativas', ['marca' => $marca, 'chave' => $hash]);
        $maisAntiga = $db->fetchOne(
            'SELECT MIN(ocorrida_em) FROM tentativas WHERE chave = ? AND ocorrida_em > ?',
            [$hash, $inicio],
        );

        return max(1, (int) $maisAntiga - $inicio);
    }

    public function desfazer(string $marca): void
    {
        $this->connection->db()->delete('tentativas', ['marca' => $marca]);
    }

    public function limpar(string $chave): void
    {
        $this->connection->db()->delete('tentativas', ['chave' => $this->hash($chave)]);
    }

    private function hash(string $chave): string
    {
        return hash('sha256', $chave);
    }
}
