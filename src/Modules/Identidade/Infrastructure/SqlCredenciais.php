<?php

declare(strict_types=1);

namespace Clube\Modules\Identidade\Infrastructure;

use Clube\Kernel\Database\Carimbo;
use Clube\Kernel\Database\Connection;
use Clube\Kernel\Support\Relogio;
use Clube\Modules\Identidade\Domain\Credenciais;
use Psr\Clock\ClockInterface;

/**
 * Nos meios com uma credencial por pessoa, o identificador é o próprio id do usuário.
 */
final class SqlCredenciais implements Credenciais
{
    public function __construct(
        private readonly Connection $connection,
        private readonly ClockInterface $relogio = new Relogio(),
    ) {
    }

    public function segredo(int $usuarioId, string $meio): ?string
    {
        $segredo = $this->connection->db()->fetchOne(
            'SELECT segredo FROM credenciais WHERE meio = ? AND identificador = ? AND revogada_em IS NULL',
            [$meio, (string) $usuarioId],
        );

        return $segredo === false ? null : (string) $segredo;
    }

    public function definir(int $usuarioId, string $meio, string $segredo): void
    {
        $db = $this->connection->db();
        $chave = ['meio' => $meio, 'identificador' => (string) $usuarioId];
        $existe = $db->fetchOne('SELECT id FROM credenciais WHERE meio = ? AND identificador = ?', array_values($chave));

        if ($existe !== false) {
            $db->update('credenciais', ['segredo' => $segredo, 'revogada_em' => null], $chave);

            return;
        }
        $db->insert('credenciais', $chave + [
            'usuario_id' => $usuarioId,
            'segredo' => $segredo,
            'criada_em' => $this->agora(),
        ]);
    }

    public function revogar(int $usuarioId, string $meio): void
    {
        $this->connection->db()->executeStatement(
            'UPDATE credenciais SET revogada_em = ? WHERE meio = ? AND identificador = ? AND revogada_em IS NULL',
            [$this->agora(), $meio, (string) $usuarioId],
        );
    }

    public function registrarUso(int $usuarioId, string $meio): void
    {
        $this->connection->db()->update(
            'credenciais',
            ['ultimo_uso_em' => $this->agora()],
            ['meio' => $meio, 'identificador' => (string) $usuarioId],
        );
    }

    private function agora(): string
    {
        return Carimbo::gravar($this->relogio->now());
    }
}
