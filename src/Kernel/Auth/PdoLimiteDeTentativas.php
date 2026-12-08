<?php

declare(strict_types=1);

namespace Clube\Kernel\Auth;

use Clube\Kernel\Database\Connection;
use PDO;

final class PdoLimiteDeTentativas implements LimiteDeTentativas
{
    private const int GUARDAR_POR_SEGUNDOS = 86400;

    /**
     * @param (\Closure(): int)|null $relogio segundos desde 1970 (trocado nos testes)
     */
    public function __construct(
        private readonly Connection $connection,
        private readonly ?\Closure $relogio = null,
    ) {
    }

    public function tentar(string $chave, string $marca, int $limite, int $janelaSegundos): int
    {
        $agora = $this->relogio !== null ? ($this->relogio)() : time();
        $inicio = $agora - $janelaSegundos;
        $hash = $this->hash($chave);
        $pdo = $this->connection->pdo();

        // Contar e gravar em um só comando: não há intervalo para outro pedido passar.
        $stmt = $pdo->prepare(
            'INSERT INTO tentativas (marca, chave, ocorrida_em)
             SELECT :marca, :chave, :agora
              WHERE (SELECT COUNT(*) FROM tentativas WHERE chave = :contada AND ocorrida_em > :inicio) < :limite'
        );
        $stmt->bindValue('marca', $marca);
        $stmt->bindValue('chave', $hash);
        $stmt->bindValue('agora', $agora, PDO::PARAM_INT);
        $stmt->bindValue('contada', $hash);
        $stmt->bindValue('inicio', $inicio, PDO::PARAM_INT);
        $stmt->bindValue('limite', $limite, PDO::PARAM_INT);
        $stmt->execute();

        if ($stmt->rowCount() > 0) {
            $pdo->prepare('DELETE FROM tentativas WHERE ocorrida_em < ?')
                ->execute([$agora - max($janelaSegundos, self::GUARDAR_POR_SEGUNDOS)]);

            return 0;
        }

        $stmt = $pdo->prepare('SELECT MIN(ocorrida_em) FROM tentativas WHERE chave = ? AND ocorrida_em > ?');
        $stmt->execute([$hash, $inicio]);

        return max(1, (int) $stmt->fetchColumn() - $inicio);
    }

    public function desfazer(string $marca): void
    {
        $this->connection->pdo()->prepare('DELETE FROM tentativas WHERE marca = ?')->execute([$marca]);
    }

    public function limpar(string $chave): void
    {
        $this->connection->pdo()->prepare('DELETE FROM tentativas WHERE chave = ?')->execute([$this->hash($chave)]);
    }

    private function hash(string $chave): string
    {
        return hash('sha256', $chave);
    }
}
