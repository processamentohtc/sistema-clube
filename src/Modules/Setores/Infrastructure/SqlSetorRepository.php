<?php

declare(strict_types=1);

namespace Clube\Modules\Setores\Infrastructure;

use Clube\Kernel\Database\Carimbo;
use Clube\Kernel\Database\Connection;
use Clube\Modules\Setores\Domain\Setor;
use Clube\Modules\Setores\Domain\SetorRepository;
use Clube\Shared\Pagina;
use Clube\Shared\TextoDeBusca;
use Psr\Clock\ClockInterface;

/**
 * `busca` é o nome sem acento nem maiúscula. `nome_ativo` repete esse texto enquanto o
 * registro vale e fica nulo quando é excluído: o banco impede dois nomes iguais e permite
 * reaproveitar o nome de um excluído.
 */
final class SqlSetorRepository implements SetorRepository
{
    public function __construct(
        private readonly Connection $connection,
        private readonly ClockInterface $relogio,
    ) {
    }

    public function salvar(Setor $setor): int
    {
        $db = $this->connection->db();
        $busca = TextoDeBusca::de($setor->nome());
        $colunas = ['nome' => $setor->nome(), 'busca' => $busca, 'nome_ativo' => $busca];
        $id = $setor->id();

        if ($id === null) {
            $db->insert('setores', $colunas + ['criado_em' => Carimbo::gravar($this->relogio->now())]);

            return (int) $db->lastInsertId();
        }
        if ($this->porId($id) !== null) { // excluído não volta por uma edição
            $db->update('setores', $colunas, ['id' => $id]);
        }

        return $id;
    }

    public function porId(int $id): ?Setor
    {
        $linha = $this->connection->db()->fetchAssociative('SELECT * FROM setores WHERE id = ? AND excluido_em IS NULL', [$id]);

        return $linha === false ? null : $this->montar($linha);
    }

    public function procurar(string $termo, int $pagina): Pagina
    {
        $db = $this->connection->db();
        $onde = "FROM setores WHERE excluido_em IS NULL AND busca LIKE ? ESCAPE '!'";
        $trecho = TextoDeBusca::trecho($termo);
        $linhas = $db->fetchAllAssociative(
            sprintf('SELECT * %s ORDER BY busca, id LIMIT %d OFFSET %d', $onde, Pagina::POR_PAGINA, Pagina::inicio($pagina)),
            [$trecho],
        );

        return new Pagina(
            array_map($this->montar(...), $linhas),
            $pagina,
            (int) $db->fetchOne('SELECT COUNT(*) ' . $onde, [$trecho]),
        );
    }

    public function nomeEmUso(string $nome, ?int $exceto = null): bool
    {
        $id = $this->connection->db()->fetchOne('SELECT id FROM setores WHERE nome_ativo = ?', [TextoDeBusca::de($nome)]);

        return $id !== false && (int) $id !== $exceto;
    }

    public function excluir(int $id): void
    {
        $this->connection->db()->executeStatement(
            'UPDATE setores SET excluido_em = ?, nome_ativo = NULL WHERE id = ? AND excluido_em IS NULL',
            [Carimbo::gravar($this->relogio->now()), $id],
        );
    }

    /**
     * @param array<string,mixed> $linha
     */
    private function montar(array $linha): Setor
    {
        return new Setor((int) $linha['id'], (string) $linha['nome']);
    }
}
