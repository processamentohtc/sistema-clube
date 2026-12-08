<?php

declare(strict_types=1);

namespace Clube\Modules\Associados\Infrastructure;

use Clube\Kernel\Database\Carimbo;
use Clube\Kernel\Database\Connection;
use Clube\Kernel\Support\Relogio;
use Clube\Modules\Associados\Domain\Associado;
use Clube\Modules\Associados\Domain\AssociadoRepository;
use Clube\Modules\Associados\Domain\Dependente;
use Clube\Modules\Associados\Domain\SituacaoAssociado;
use Clube\Shared\Cpf;
use Doctrine\DBAL\Connection as DbalConnection;
use Psr\Clock\ClockInterface;

/**
 * Repositório de Associado (data-mapper manual). Converte linhas do banco em
 * entidades e vice-versa, mantendo o domínio puro.
 */
final class SqlAssociadoRepository implements AssociadoRepository
{
    public function __construct(
        private readonly Connection $connection,
        private readonly ClockInterface $relogio = new Relogio(),
    ) {
    }

    public function salvar(Associado $associado): int
    {
        return $this->connection->db()->transactional(function (DbalConnection $db) use ($associado): int {
            $id = $associado->id();
            if ($id === null) {
                $db->insert('associados', $this->colunas($associado) + [
                    'criado_em' => Carimbo::gravar($this->relogio->now()),
                ]);
                $id = (int) $db->lastInsertId();
                $associado->defineId($id);
            } else {
                $db->update('associados', $this->colunas($associado), ['id' => $id]);
                $db->delete('dependentes', ['associado_id' => $id]);
            }

            foreach ($associado->dependentes() as $dependente) {
                $db->insert('dependentes', [
                    'associado_id' => $id,
                    'nome' => $dependente->nome,
                    'parentesco' => $dependente->parentesco,
                    'nascimento' => $dependente->nascimento,
                ]);
            }

            return $id;
        });
    }

    public function porId(int $id): ?Associado
    {
        $db = $this->connection->db();
        $row = $db->fetchAssociative('SELECT * FROM associados WHERE id = ? AND excluido_em IS NULL', [$id]);
        if ($row === false) {
            return null;
        }

        return $this->hidratar(
            $row,
            $db->fetchAllAssociative('SELECT * FROM dependentes WHERE associado_id = ? ORDER BY id', [$id]),
        );
    }

    public function todos(): array
    {
        $rows = $this->connection->db()
            ->fetchAllAssociative('SELECT * FROM associados WHERE excluido_em IS NULL ORDER BY nome');

        return array_map(fn (array $row): Associado => $this->hidratar($row, []), $rows);
    }

    public function excluir(int $id): void
    {
        $this->connection->db()->executeStatement(
            'UPDATE associados SET excluido_em = ? WHERE id = ? AND excluido_em IS NULL',
            [Carimbo::gravar($this->relogio->now()), $id],
        );
    }

    public function existeCpf(string $cpf, ?int $ignorarId = null): bool
    {
        $id = $this->connection->db()->fetchOne('SELECT id FROM associados WHERE cpf = ?', [$cpf]);

        return $id !== false && (int) $id !== $ignorarId;
    }

    /**
     * @return array<string,int|string|null>
     */
    private function colunas(Associado $associado): array
    {
        return [
            'nome' => $associado->nome(),
            'cpf' => $associado->cpf()->valor(),
            'email' => $associado->email(),
            'telefone' => $associado->telefone(),
            'categoria_id' => $associado->categoriaId(),
            'situacao' => $associado->situacao()->value,
            'consentimento_em' => Carimbo::gravarOpcional($associado->consentimentoEm()),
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
            consentimentoEm: Carimbo::ler($row['consentimento_em']),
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
