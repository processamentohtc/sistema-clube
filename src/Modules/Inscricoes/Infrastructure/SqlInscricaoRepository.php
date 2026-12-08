<?php

declare(strict_types=1);

namespace Clube\Modules\Inscricoes\Infrastructure;

use Clube\Kernel\Database\Carimbo;
use Clube\Kernel\Database\Connection;
use Clube\Kernel\Support\Relogio;
use Clube\Modules\Inscricoes\Domain\DadosConvidado;
use Clube\Modules\Inscricoes\Domain\Inscricao;
use Clube\Modules\Inscricoes\Domain\InscricaoRepository;
use Clube\Modules\Inscricoes\Domain\SituacaoInscricao;
use Clube\Shared\Dinheiro;
use Psr\Clock\ClockInterface;

/**
 * Repositório de Inscrição (data-mapper manual). Valor em centavos.
 */
final class SqlInscricaoRepository implements InscricaoRepository
{
    public function __construct(
        private readonly Connection $connection,
        private readonly ClockInterface $relogio = new Relogio(),
    ) {
    }

    public function salvar(Inscricao $inscricao): int
    {
        $db = $this->connection->db();
        $id = $inscricao->id();

        if ($id !== null) {
            $db->update('inscricoes', ['situacao' => $inscricao->situacao()->value], ['id' => $id]);

            return $id;
        }

        $convidado = $inscricao->convidado();
        $db->insert('inscricoes', [
            'evento_id' => $inscricao->eventoId(),
            'associado_id' => $inscricao->associadoId(),
            'valor' => $inscricao->valor()->centavos(),
            'situacao' => $inscricao->situacao()->value,
            'convidado_nome' => $convidado?->nome,
            'convidado_email' => $convidado?->email,
            'convidado_telefone' => $convidado?->telefone,
            'consentimento_em' => Carimbo::gravarOpcional($inscricao->consentimentoEm()),
            'codigo' => $inscricao->codigo(),
            'criado_em' => Carimbo::gravar($this->relogio->now()),
        ]);
        $id = (int) $db->lastInsertId();
        $inscricao->defineId($id);

        return $id;
    }

    public function porId(int $id): ?Inscricao
    {
        return $this->um('SELECT * FROM inscricoes WHERE id = ?', $id);
    }

    public function porCodigo(string $codigo): ?Inscricao
    {
        return $this->um('SELECT * FROM inscricoes WHERE codigo = ?', $codigo);
    }

    public function confirmarPendente(int $id): bool
    {
        return (int) $this->connection->db()->executeStatement(
            "UPDATE inscricoes SET situacao = 'confirmada' WHERE id = ? AND situacao = 'pendente'",
            [$id],
        ) > 0;
    }

    public function confirmarPelaEquipe(int $id): bool
    {
        return (int) $this->connection->db()->executeStatement(
            "UPDATE inscricoes SET situacao = 'confirmada', confirmada_pela_equipe_em = ? WHERE id = ? AND situacao = 'pendente'",
            [Carimbo::gravar($this->relogio->now()), $id],
        ) > 0;
    }

    public function tirarDaEspera(int $id, SituacaoInscricao $para): bool
    {
        return (int) $this->connection->db()->executeStatement(
            "UPDATE inscricoes SET situacao = ? WHERE id = ? AND situacao = 'lista_espera'",
            [$para->value, $id],
        ) > 0;
    }

    public function contarPorSituacao(int $eventoId): array
    {
        $linhas = $this->connection->db()->fetchAllKeyValue(
            'SELECT situacao, COUNT(*) FROM inscricoes WHERE evento_id = ? GROUP BY situacao',
            [$eventoId],
        );
        $quantas = [];
        foreach (SituacaoInscricao::cases() as $situacao) {
            $quantas[$situacao->value] = (int) ($linhas[$situacao->value] ?? 0);
        }

        return $quantas;
    }

    public function doAssociado(int $associadoId): array
    {
        return $this->varias('SELECT * FROM inscricoes WHERE associado_id = ? ORDER BY id DESC', $associadoId);
    }

    public function doEvento(int $eventoId): array
    {
        return $this->varias('SELECT * FROM inscricoes WHERE evento_id = ? ORDER BY id', $eventoId);
    }

    public function existeAtivaDoAssociado(int $eventoId, int $associadoId): bool
    {
        return (int) $this->connection->db()->fetchOne(
            "SELECT COUNT(*) FROM inscricoes WHERE evento_id = ? AND associado_id = ? AND situacao <> 'cancelada'",
            [$eventoId, $associadoId],
        ) > 0;
    }

    public function contarAtivasDoEvento(int $eventoId): int
    {
        return (int) $this->connection->db()->fetchOne(
            "SELECT COUNT(*) FROM inscricoes WHERE evento_id = ? AND situacao <> 'cancelada'",
            [$eventoId],
        );
    }

    public function cancelar(int $id): void
    {
        $this->connection->db()->executeStatement(
            "UPDATE inscricoes SET situacao = 'cancelada', cancelado_em = ? WHERE id = ? AND situacao <> 'cancelada'",
            [Carimbo::gravar($this->relogio->now()), $id],
        );
    }

    private function um(string $sql, int|string $valor): ?Inscricao
    {
        $row = $this->connection->db()->fetchAssociative($sql, [$valor]);

        return $row === false ? null : $this->hidratar($row);
    }

    /**
     * @return list<Inscricao>
     */
    private function varias(string $sql, int $valor): array
    {
        return array_map(
            fn (array $row): Inscricao => $this->hidratar($row),
            $this->connection->db()->fetchAllAssociative($sql, [$valor]),
        );
    }

    /**
     * @param array<string,mixed> $row
     */
    private function hidratar(array $row): Inscricao
    {
        $convidado = $row['convidado_nome'] !== null
            ? new DadosConvidado(
                nome: (string) $row['convidado_nome'],
                email: $row['convidado_email'] !== null ? (string) $row['convidado_email'] : null,
                telefone: $row['convidado_telefone'] !== null ? (string) $row['convidado_telefone'] : null,
            )
            : null;

        return new Inscricao(
            id: (int) $row['id'],
            eventoId: (int) $row['evento_id'],
            associadoId: $row['associado_id'] !== null ? (int) $row['associado_id'] : null,
            valor: new Dinheiro((int) $row['valor']),
            situacao: SituacaoInscricao::from((string) $row['situacao']),
            criadoEm: Carimbo::ler($row['criado_em']),
            canceladoEm: Carimbo::ler($row['cancelado_em']),
            convidado: $convidado,
            consentimentoEm: Carimbo::ler($row['consentimento_em']),
            codigo: $row['codigo'] !== null ? (string) $row['codigo'] : null,
            confirmadaPelaEquipeEm: Carimbo::ler($row['confirmada_pela_equipe_em']),
        );
    }
}
