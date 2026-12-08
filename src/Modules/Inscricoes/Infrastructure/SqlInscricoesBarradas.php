<?php

declare(strict_types=1);

namespace Clube\Modules\Inscricoes\Infrastructure;

use Clube\Kernel\Database\Carimbo;
use Clube\Kernel\Database\Connection;
use Clube\Kernel\Support\Relogio;
use Clube\Modules\Inscricoes\Domain\InscricoesBarradas;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Psr\Clock\ClockInterface;

final class SqlInscricoesBarradas implements InscricoesBarradas
{
    public function __construct(
        private readonly Connection $connection,
        private readonly ClockInterface $relogio = new Relogio(),
    ) {
    }

    public function registrar(int $eventoId): void
    {
        if ($this->somar($eventoId)) {
            return;
        }

        $db = $this->connection->db();
        $db->executeStatement(
            'DELETE FROM inscricoes_barradas WHERE evento_id = ? AND ultima_em <= ?',
            [$eventoId, $this->haUmDia()],
        );
        try {
            $db->insert('inscricoes_barradas', ['evento_id' => $eventoId, 'vezes' => 1, 'ultima_em' => $this->agora()]);
        } catch (UniqueConstraintViolationException) {
            $this->somar($eventoId); // outra requisição criou a linha agora mesmo
        }
    }

    /**
     * @phpstan-impure o resultado muda com o tempo
     */
    public function recentes(): array
    {
        $linhas = $this->connection->db()->fetchAllAssociative(
            'SELECT evento_id, vezes, ultima_em FROM inscricoes_barradas WHERE ultima_em > ? ORDER BY ultima_em DESC',
            [$this->haUmDia()],
        );

        $recentes = [];
        foreach ($linhas as $linha) {
            $recentes[] = [
                'eventoId' => (int) $linha['evento_id'],
                'vezes' => (int) $linha['vezes'],
                'ultimaEm' => Carimbo::ler($linha['ultima_em']) ?? $this->relogio->now(),
            ];
        }

        return $recentes;
    }

    private function somar(int $eventoId): bool
    {
        return (int) $this->connection->db()->executeStatement(
            'UPDATE inscricoes_barradas SET vezes = vezes + 1, ultima_em = ? WHERE evento_id = ? AND ultima_em > ?',
            [$this->agora(), $eventoId, $this->haUmDia()],
        ) > 0;
    }

    private function agora(): string
    {
        return Carimbo::gravar($this->relogio->now());
    }

    private function haUmDia(): string
    {
        return Carimbo::gravar($this->relogio->now()->modify('-1 day'));
    }
}
