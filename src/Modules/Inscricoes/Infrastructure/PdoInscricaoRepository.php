<?php

declare(strict_types=1);

namespace Clube\Modules\Inscricoes\Infrastructure;

use Clube\Kernel\Database\Connection;
use Clube\Modules\Eventos\Domain\Dinheiro;
use Clube\Modules\Inscricoes\Domain\DadosConvidado;
use Clube\Modules\Inscricoes\Domain\Inscricao;
use Clube\Modules\Inscricoes\Domain\InscricaoRepository;
use Clube\Modules\Inscricoes\Domain\SituacaoInscricao;

/**
 * Repositório de Inscrição sobre PDO (data-mapper manual). Valor em centavos.
 */
final class PdoInscricaoRepository implements InscricaoRepository
{
    public function __construct(private readonly Connection $connection)
    {
    }

    public function salvar(Inscricao $inscricao): int
    {
        $pdo = $this->connection->pdo();

        if ($inscricao->id() === null) {
            $convidado = $inscricao->convidado();
            $stmt = $pdo->prepare(
                'INSERT INTO inscricoes
                    (evento_id, associado_id, valor, situacao,
                     convidado_nome, convidado_email, convidado_telefone, consentimento_em, codigo)
                 VALUES (:evento, :associado, :valor, :situacao,
                     :conv_nome, :conv_email, :conv_tel, :consentimento, :codigo)'
            );
            $stmt->execute([
                'evento' => $inscricao->eventoId(),
                'associado' => $inscricao->associadoId(),
                'valor' => $inscricao->valor()->centavos(),
                'situacao' => $inscricao->situacao()->value,
                'conv_nome' => $convidado?->nome,
                'conv_email' => $convidado?->email,
                'conv_tel' => $convidado?->telefone,
                'consentimento' => $inscricao->consentimentoEm(),
                'codigo' => $inscricao->codigo(),
            ]);
            $id = (int) $pdo->lastInsertId();
            $inscricao->defineId($id);

            return $id;
        }

        $id = $inscricao->id();
        $stmt = $pdo->prepare('UPDATE inscricoes SET situacao = :situacao WHERE id = :id');
        $stmt->execute(['situacao' => $inscricao->situacao()->value, 'id' => $id]);

        return $id;
    }

    public function porId(int $id): ?Inscricao
    {
        $stmt = $this->connection->pdo()->prepare('SELECT * FROM inscricoes WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch();

        return $row === false ? null : $this->hidratar($row);
    }

    public function porCodigo(string $codigo): ?Inscricao
    {
        $stmt = $this->connection->pdo()->prepare('SELECT * FROM inscricoes WHERE codigo = ? LIMIT 1');
        $stmt->execute([$codigo]);
        $row = $stmt->fetch();

        return $row === false ? null : $this->hidratar($row);
    }

    public function confirmarPendente(int $id): bool
    {
        $stmt = $this->connection->pdo()->prepare(
            "UPDATE inscricoes SET situacao = 'confirmada' WHERE id = ? AND situacao = 'pendente'"
        );
        $stmt->execute([$id]);

        return $stmt->rowCount() > 0;
    }

    public function doAssociado(int $associadoId): array
    {
        $stmt = $this->connection->pdo()
            ->prepare('SELECT * FROM inscricoes WHERE associado_id = ? ORDER BY id DESC');
        $stmt->execute([$associadoId]);
        /** @var list<array<string,mixed>> $rows */
        $rows = $stmt->fetchAll();

        return array_map(fn (array $row): Inscricao => $this->hidratar($row), $rows);
    }

    public function doEvento(int $eventoId): array
    {
        $stmt = $this->connection->pdo()
            ->prepare('SELECT * FROM inscricoes WHERE evento_id = ? ORDER BY id');
        $stmt->execute([$eventoId]);
        /** @var list<array<string,mixed>> $rows */
        $rows = $stmt->fetchAll();

        return array_map(fn (array $row): Inscricao => $this->hidratar($row), $rows);
    }

    public function existeAtivaDoAssociado(int $eventoId, int $associadoId): bool
    {
        $stmt = $this->connection->pdo()->prepare(
            "SELECT 1 FROM inscricoes
              WHERE evento_id = ? AND associado_id = ? AND situacao <> 'cancelada'
              LIMIT 1"
        );
        $stmt->execute([$eventoId, $associadoId]);

        return $stmt->fetchColumn() !== false;
    }

    public function contarAtivasDoEvento(int $eventoId): int
    {
        $stmt = $this->connection->pdo()->prepare(
            "SELECT COUNT(*) FROM inscricoes WHERE evento_id = ? AND situacao <> 'cancelada'"
        );
        $stmt->execute([$eventoId]);

        return (int) $stmt->fetchColumn();
    }

    public function cancelar(int $id): void
    {
        $stmt = $this->connection->pdo()->prepare(
            "UPDATE inscricoes
                SET situacao = 'cancelada', cancelado_em = datetime('now')
              WHERE id = ? AND situacao <> 'cancelada'"
        );
        $stmt->execute([$id]);
    }

    /**
     * @param array<string,mixed> $row
     */
    private function hidratar(array $row): Inscricao
    {
        $convidado = ($row['convidado_nome'] ?? null) !== null
            ? new DadosConvidado(
                nome: (string) $row['convidado_nome'],
                email: ($row['convidado_email'] ?? null) !== null ? (string) $row['convidado_email'] : null,
                telefone: ($row['convidado_telefone'] ?? null) !== null ? (string) $row['convidado_telefone'] : null,
            )
            : null;

        return new Inscricao(
            id: (int) $row['id'],
            eventoId: (int) $row['evento_id'],
            associadoId: $row['associado_id'] !== null ? (int) $row['associado_id'] : null,
            valor: new Dinheiro((int) $row['valor']),
            situacao: SituacaoInscricao::from((string) $row['situacao']),
            criadoEm: $row['criado_em'] !== null ? (string) $row['criado_em'] : null,
            canceladoEm: $row['cancelado_em'] !== null ? (string) $row['cancelado_em'] : null,
            convidado: $convidado,
            consentimentoEm: ($row['consentimento_em'] ?? null) !== null ? (string) $row['consentimento_em'] : null,
            codigo: ($row['codigo'] ?? null) !== null ? (string) $row['codigo'] : null,
        );
    }
}
