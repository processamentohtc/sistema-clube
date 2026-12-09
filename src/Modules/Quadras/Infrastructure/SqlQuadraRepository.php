<?php

declare(strict_types=1);

namespace Clube\Modules\Quadras\Infrastructure;

use Clube\Kernel\Database\Carimbo;
use Clube\Kernel\Database\Connection;
use Clube\Modules\Quadras\Domain\HoraDoDia;
use Clube\Modules\Quadras\Domain\Quadra;
use Clube\Modules\Quadras\Domain\QuadraRepository;
use Clube\Shared\Pagina;
use Clube\Shared\TextoDeBusca;
use Psr\Clock\ClockInterface;

/**
 * `busca` é o nome sem acento nem maiúscula. `nome_ativo` repete esse texto enquanto o
 * registro vale e fica nulo quando é excluído: o banco impede dois nomes iguais e permite
 * reaproveitar o nome de um excluído.
 */
final class SqlQuadraRepository implements QuadraRepository
{
    public function __construct(
        private readonly Connection $connection,
        private readonly ClockInterface $relogio,
    ) {
    }

    public function salvar(Quadra $quadra): int
    {
        $db = $this->connection->db();
        $busca = TextoDeBusca::de($quadra->nome());
        $colunas = [
            'nome' => $quadra->nome(),
            'busca' => $busca,
            'nome_ativo' => $busca,
            'descricao' => $quadra->descricao(),
            'abre' => $quadra->abre()->texto(),
            'fecha' => $quadra->fecha()->texto(),
            'duracao' => $quadra->duracao(),
            'aceita_reservas' => $quadra->aceitaReservas() ? 1 : 0,
        ];
        $id = $quadra->id();

        if ($id === null) {
            $db->insert('quadras', $colunas + ['criado_em' => Carimbo::gravar($this->relogio->now())]);

            return (int) $db->lastInsertId();
        }
        if ($this->porId($id) !== null) { // excluída não volta por uma edição
            $db->update('quadras', $colunas, ['id' => $id]);
        }

        return $id;
    }

    public function porId(int $id): ?Quadra
    {
        $linha = $this->connection->db()->fetchAssociative('SELECT * FROM quadras WHERE id = ? AND excluido_em IS NULL', [$id]);

        return $linha === false ? null : $this->montar($linha);
    }

    public function todas(): array
    {
        $linhas = $this->connection->db()->fetchAllAssociative('SELECT * FROM quadras WHERE excluido_em IS NULL ORDER BY busca, id');

        return array_map($this->montar(...), $linhas);
    }

    public function procurar(string $termo, int $pagina): Pagina
    {
        $db = $this->connection->db();
        $onde = "FROM quadras WHERE excluido_em IS NULL AND busca LIKE ? ESCAPE '!'";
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
        $id = $this->connection->db()->fetchOne('SELECT id FROM quadras WHERE nome_ativo = ?', [TextoDeBusca::de($nome)]);

        return $id !== false && (int) $id !== $exceto;
    }

    public function excluir(int $id): void
    {
        $this->connection->db()->executeStatement(
            'UPDATE quadras SET excluido_em = ?, nome_ativo = NULL WHERE id = ? AND excluido_em IS NULL',
            [Carimbo::gravar($this->relogio->now()), $id],
        );
    }

    /**
     * @param array<string,mixed> $linha
     */
    private function montar(array $linha): Quadra
    {
        return new Quadra(
            (int) $linha['id'],
            (string) $linha['nome'],
            HoraDoDia::deTexto((string) $linha['abre']),
            HoraDoDia::deTexto((string) $linha['fecha']),
            (int) $linha['duracao'],
            (bool) $linha['aceita_reservas'],
            $linha['descricao'] === null ? null : (string) $linha['descricao'],
        );
    }
}
