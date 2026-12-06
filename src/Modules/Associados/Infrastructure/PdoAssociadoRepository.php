<?php

declare(strict_types=1);

namespace Clube\Modules\Associados\Infrastructure;

use Clube\Kernel\Database\Connection;
use Clube\Modules\Associados\Domain\Associado;
use Clube\Modules\Associados\Domain\AssociadoRepository;
use Clube\Modules\Associados\Domain\Cpf;
use Clube\Modules\Associados\Domain\Dependente;
use Clube\Modules\Associados\Domain\SituacaoAssociado;
use PDO;

/**
 * Repositório de Associado sobre PDO (data-mapper manual). Converte linhas
 * do banco em entidades e vice-versa, mantendo o domínio puro.
 */
final class PdoAssociadoRepository implements AssociadoRepository
{
    public function __construct(private readonly Connection $connection)
    {
    }

    public function salvar(Associado $associado): int
    {
        $pdo = $this->connection->pdo();
        $pdo->beginTransaction();
        try {
            if ($associado->id() === null) {
                $stmt = $pdo->prepare(
                    'INSERT INTO associados (nome, cpf, email, telefone, categoria_id, situacao, consentimento_em)
                     VALUES (:nome, :cpf, :email, :telefone, :categoria, :situacao, :consentimento)'
                );
                $stmt->execute($this->parametros($associado));
                $id = (int) $pdo->lastInsertId();
                $associado->defineId($id);
            } else {
                $id = $associado->id();
                $stmt = $pdo->prepare(
                    'UPDATE associados
                        SET nome = :nome, cpf = :cpf, email = :email, telefone = :telefone,
                            categoria_id = :categoria, situacao = :situacao, consentimento_em = :consentimento
                      WHERE id = :id'
                );
                $stmt->execute($this->parametros($associado) + ['id' => $id]);
                $pdo->prepare('DELETE FROM dependentes WHERE associado_id = ?')->execute([$id]);
            }

            $dep = $pdo->prepare(
                'INSERT INTO dependentes (associado_id, nome, parentesco, nascimento)
                 VALUES (?, ?, ?, ?)'
            );
            foreach ($associado->dependentes() as $dependente) {
                $dep->execute([$id, $dependente->nome, $dependente->parentesco, $dependente->nascimento]);
            }

            $pdo->commit();

            return $id;
        } catch (\Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    public function porId(int $id): ?Associado
    {
        $pdo = $this->connection->pdo();
        $stmt = $pdo->prepare('SELECT * FROM associados WHERE id = ? AND excluido_em IS NULL LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if ($row === false) {
            return null;
        }

        $depStmt = $pdo->prepare('SELECT * FROM dependentes WHERE associado_id = ? ORDER BY id');
        $depStmt->execute([$id]);
        /** @var list<array<string,mixed>> $deps */
        $deps = $depStmt->fetchAll();

        return $this->hidratar($row, $deps);
    }

    public function todos(): array
    {
        $rows = $this->connection->pdo()
            ->query('SELECT * FROM associados WHERE excluido_em IS NULL ORDER BY nome')
            ->fetchAll();

        return array_map(fn (array $row): Associado => $this->hidratar($row, []), $rows);
    }

    public function excluir(int $id): void
    {
        $stmt = $this->connection->pdo()
            ->prepare("UPDATE associados SET excluido_em = datetime('now') WHERE id = ? AND excluido_em IS NULL");
        $stmt->execute([$id]);
    }

    public function existeCpf(string $cpf, ?int $ignorarId = null): bool
    {
        $sql = 'SELECT 1 FROM associados WHERE cpf = ?';
        $parametros = [$cpf];
        if ($ignorarId !== null) {
            $sql .= ' AND id <> ?';
            $parametros[] = $ignorarId;
        }
        $stmt = $this->connection->pdo()->prepare($sql . ' LIMIT 1');
        $stmt->execute($parametros);

        return $stmt->fetchColumn() !== false;
    }

    /**
     * @return array<string,mixed>
     */
    private function parametros(Associado $associado): array
    {
        return [
            'nome' => $associado->nome(),
            'cpf' => $associado->cpf()->valor(),
            'email' => $associado->email(),
            'telefone' => $associado->telefone(),
            'categoria' => $associado->categoriaId(),
            'situacao' => $associado->situacao()->value,
            'consentimento' => $associado->consentimentoEm(),
        ];
    }

    /**
     * @param array<string,mixed> $row
     * @param list<array<string,mixed>> $deps
     */
    private function hidratar(array $row, array $deps): Associado
    {
        $associado = new Associado(
            id: (int) $row['id'],
            nome: (string) $row['nome'],
            cpf: new Cpf((string) $row['cpf']),
            email: $row['email'] !== null ? (string) $row['email'] : null,
            telefone: $row['telefone'] !== null ? (string) $row['telefone'] : null,
            categoriaId: $row['categoria_id'] !== null ? (int) $row['categoria_id'] : null,
            situacao: SituacaoAssociado::from((string) $row['situacao']),
            consentimentoEm: $row['consentimento_em'] !== null ? (string) $row['consentimento_em'] : null,
        );

        foreach ($deps as $dep) {
            $associado->adicionarDependente(new Dependente(
                id: (int) $dep['id'],
                nome: (string) $dep['nome'],
                parentesco: $dep['parentesco'] !== null ? (string) $dep['parentesco'] : null,
                nascimento: $dep['nascimento'] !== null ? (string) $dep['nascimento'] : null,
            ));
        }

        return $associado;
    }
}
