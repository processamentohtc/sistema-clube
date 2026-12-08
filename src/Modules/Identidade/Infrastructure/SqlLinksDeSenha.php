<?php

declare(strict_types=1);

namespace Clube\Modules\Identidade\Infrastructure;

use Clube\Kernel\Database\Carimbo;
use Clube\Kernel\Database\Connection;
use Clube\Modules\Identidade\Domain\LinksDeSenha;
use Psr\Clock\ClockInterface;

final class SqlLinksDeSenha implements LinksDeSenha
{
    public function __construct(
        private readonly Connection $connection,
        private readonly ClockInterface $relogio,
    ) {
    }

    public function criar(int $usuarioId, \DateTimeImmutable $validoAte): string
    {
        $codigo = bin2hex(random_bytes(32));
        $this->connection->db()->transactional(function () use ($usuarioId, $validoAte, $codigo): void {
            $this->cancelar($usuarioId);
            $this->connection->db()->insert('links_de_senha', [
                'usuario_id' => $usuarioId,
                'resumo' => $this->resumo($codigo),
                'valido_ate' => Carimbo::gravar($validoAte),
            ]);
        });

        return $codigo;
    }

    public function dono(#[\SensitiveParameter] string $codigo): ?int
    {
        $id = $this->connection->db()->fetchOne(
            'SELECT usuario_id FROM links_de_senha WHERE resumo = ? AND valido_ate > ?',
            [$this->resumo($codigo), $this->agora()],
        );

        return $id === false ? null : (int) $id;
    }

    public function usar(#[\SensitiveParameter] string $codigo): ?int
    {
        $id = $this->dono($codigo);
        // Dois envios juntos: só um apaga a linha, e só ele ganha.
        $apagados = $this->connection->db()->executeStatement(
            'DELETE FROM links_de_senha WHERE resumo = ? AND valido_ate > ?',
            [$this->resumo($codigo), $this->agora()],
        );

        return $apagados === 1 ? $id : null;
    }

    public function cancelar(int $usuarioId): void
    {
        $this->connection->db()->delete('links_de_senha', ['usuario_id' => $usuarioId]);
    }

    private function resumo(#[\SensitiveParameter] string $codigo): string
    {
        return hash('sha256', $codigo);
    }

    private function agora(): string
    {
        return Carimbo::gravar($this->relogio->now());
    }
}
