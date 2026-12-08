<?php

declare(strict_types=1);

namespace Clube\Modules\Identidade\Infrastructure;

use Clube\Kernel\Database\Connection;
use Clube\Kernel\Rbac\Papel;
use Clube\Modules\Identidade\Domain\PapelDeAcesso;
use Clube\Modules\Identidade\Domain\PapelRepository;
use Clube\Shared\TextoDeBusca;

final class SqlPapelRepository implements PapelRepository
{
    public function __construct(private readonly Connection $connection)
    {
    }

    public function todos(): array
    {
        $papeis = array_map($this->montar(...), $this->connection->db()->fetchAllAssociative(
            'SELECT id, nome, descricao FROM papeis WHERE nome <> ?',
            [Papel::Administrador->value],
        ));
        usort($papeis, static fn (PapelDeAcesso $a, PapelDeAcesso $b): int => TextoDeBusca::de($a->nome) <=> TextoDeBusca::de($b->nome));

        return $papeis;
    }

    public function porId(int $id): ?PapelDeAcesso
    {
        $linha = $this->connection->db()->fetchAssociative(
            'SELECT id, nome, descricao FROM papeis WHERE id = ? AND nome <> ?',
            [$id, Papel::Administrador->value],
        );

        return $linha === false ? null : $this->montar($linha);
    }

    public function salvar(PapelDeAcesso $papel): int
    {
        return $this->connection->db()->transactional(function () use ($papel): int {
            $db = $this->connection->db();
            $colunas = ['nome' => $papel->nome, 'descricao' => $papel->descricao];
            $id = $papel->id;
            if ($id === null) {
                $db->insert('papeis', $colunas);
                $id = (int) $db->lastInsertId();
            } else {
                $db->update('papeis', $colunas, ['id' => $id]);
            }

            $db->delete('permissao_papel', ['papel_id' => $id]);
            foreach ($papel->permissoes as $nome) {
                $permissao = $db->fetchOne('SELECT id FROM permissoes WHERE nome = ?', [$nome]);
                if ($permissao !== false) {
                    $db->insert('permissao_papel', ['permissao_id' => (int) $permissao, 'papel_id' => $id]);
                }
            }

            return $id;
        });
    }

    public function excluir(int $id): void
    {
        $this->connection->db()->delete('papeis', ['id' => $id]);
    }

    public function nomeEmUso(string $nome, ?int $exceto = null): bool
    {
        $procurado = TextoDeBusca::de($nome);
        foreach ($this->connection->db()->fetchAllKeyValue('SELECT id, nome FROM papeis') as $id => $existente) {
            if ((int) $id !== $exceto && TextoDeBusca::de((string) $existente) === $procurado) {
                return true;
            }
        }

        return false;
    }

    public function emUsoPor(int $id): int
    {
        return (int) $this->connection->db()->fetchOne('SELECT COUNT(*) FROM papel_usuario WHERE papel_id = ?', [$id]);
    }

    public function permissoesDe(int $usuarioId): array
    {
        return array_map('strval', $this->connection->db()->fetchFirstColumn(
            'SELECT DISTINCT p.nome FROM permissoes p
               JOIN permissao_papel pp ON pp.permissao_id = p.id
               JOIN papel_usuario pu ON pu.papel_id = pp.papel_id
              WHERE pu.usuario_id = ? ORDER BY p.nome',
            [$usuarioId],
        ));
    }

    /**
     * @param array<string,mixed> $linha
     */
    private function montar(array $linha): PapelDeAcesso
    {
        return new PapelDeAcesso(
            (int) $linha['id'],
            (string) $linha['nome'],
            $linha['descricao'] !== null ? (string) $linha['descricao'] : null,
            array_map('strval', $this->connection->db()->fetchFirstColumn(
                'SELECT p.nome FROM permissoes p JOIN permissao_papel pp ON pp.permissao_id = p.id WHERE pp.papel_id = ? ORDER BY p.nome',
                [$linha['id']],
            )),
        );
    }
}
