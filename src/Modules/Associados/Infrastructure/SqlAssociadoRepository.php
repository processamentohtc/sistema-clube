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
use Clube\Shared\Pagina;
use Clube\Shared\TextoDeBusca;
use Doctrine\DBAL\ArrayParameterType;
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

    public function porIds(array $ids): array
    {
        $associados = [];
        $linhas = $ids === [] ? [] : $this->connection->db()->fetchAllAssociative(
            'SELECT * FROM associados WHERE id IN (?) AND excluido_em IS NULL',
            [array_values(array_unique($ids))],
            [ArrayParameterType::INTEGER],
        );
        foreach ($linhas as $linha) {
            $associados[(int) $linha['id']] = $this->hidratar($linha, []);
        }

        return $associados;
    }

    public function procurar(string $termo, ?SituacaoAssociado $situacao, int $pagina): Pagina
    {
        $db = $this->connection->db();
        $onde = "FROM associados WHERE excluido_em IS NULL AND busca LIKE ? ESCAPE '!'" . ($situacao === null ? '' : ' AND situacao = ?');
        $valores = [TextoDeBusca::trecho($termo), ...($situacao === null ? [] : [$situacao->value])];
        $linhas = $db->fetchAllAssociative(
            sprintf('SELECT * %s ORDER BY busca, id LIMIT %d OFFSET %d', $onde, Pagina::POR_PAGINA, Pagina::inicio($pagina)),
            $valores,
        );

        $dependentes = [];
        $ids = array_map(static fn (array $linha): int => (int) $linha['id'], $linhas);
        foreach (
            $ids === [] ? [] : $db->fetchAllAssociative(
                'SELECT * FROM dependentes WHERE associado_id IN (?) ORDER BY id',
                [$ids],
                [ArrayParameterType::INTEGER],
            ) as $dependente
        ) {
            $dependentes[(int) $dependente['associado_id']][] = $dependente;
        }

        return new Pagina(
            array_map(fn (array $linha): Associado => $this->hidratar($linha, $dependentes[(int) $linha['id']] ?? []), $linhas),
            $pagina,
            (int) $db->fetchOne('SELECT COUNT(*) ' . $onde, $valores),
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
        $telefone = (string) $associado->telefone();

        return [
            'busca' => TextoDeBusca::de(
                $associado->nome(),
                $associado->cpf()->valor(),
                $associado->cpf()->formatado(),
                (string) $associado->email(),
                $telefone,
                (string) preg_replace('/\D/', '', $telefone),
                ...array_map(static fn (Dependente $d): string => $d->nome, $associado->dependentes()),
            ),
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
