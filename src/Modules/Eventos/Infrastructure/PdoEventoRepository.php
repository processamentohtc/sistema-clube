<?php

declare(strict_types=1);

namespace Clube\Modules\Eventos\Infrastructure;

use Clube\Kernel\Database\Connection;
use Clube\Modules\Eventos\Domain\Dinheiro;
use Clube\Modules\Eventos\Domain\Evento;
use Clube\Modules\Eventos\Domain\EventoRepository;
use Clube\Modules\Eventos\Domain\SituacaoEvento;

/**
 * Repositório de Evento sobre PDO (data-mapper manual). Datas ficam como texto
 * ISO; a taxa, em centavos (inteiro).
 */
final class PdoEventoRepository implements EventoRepository
{
    private const FORMATO_DATA = 'Y-m-d H:i:s';

    public function __construct(private readonly Connection $connection)
    {
    }

    public function salvar(Evento $evento): int
    {
        $pdo = $this->connection->pdo();

        if ($evento->id() === null) {
            $stmt = $pdo->prepare(
                'INSERT INTO eventos (titulo, descricao, local, inicio_em, inscricoes_ate, vagas,
                                      taxa_associado, taxa_convidado, situacao)
                 VALUES (:titulo, :descricao, :local, :inicio, :inscricoes_ate, :vagas,
                         :taxa_associado, :taxa_convidado, :situacao)'
            );
            $stmt->execute($this->parametros($evento));
            $id = (int) $pdo->lastInsertId();
            $evento->defineId($id);

            return $id;
        }

        $id = $evento->id();
        $stmt = $pdo->prepare(
            'UPDATE eventos
                SET titulo = :titulo, descricao = :descricao, local = :local, inicio_em = :inicio,
                    inscricoes_ate = :inscricoes_ate, vagas = :vagas,
                    taxa_associado = :taxa_associado, taxa_convidado = :taxa_convidado, situacao = :situacao
              WHERE id = :id AND excluido_em IS NULL'
        );
        $stmt->execute($this->parametros($evento) + ['id' => $id]);

        return $id;
    }

    public function porId(int $id): ?Evento
    {
        $stmt = $this->connection->pdo()
            ->prepare('SELECT * FROM eventos WHERE id = ? AND excluido_em IS NULL LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if ($row === false) {
            return null;
        }

        return $this->hidratar($row);
    }

    public function porToken(string $token): ?Evento
    {
        $stmt = $this->connection->pdo()
            ->prepare('SELECT * FROM eventos WHERE token_convite = ? AND excluido_em IS NULL LIMIT 1');
        $stmt->execute([$token]);
        $row = $stmt->fetch();

        return $row === false ? null : $this->hidratar($row);
    }

    public function definirTokenConvite(int $eventoId, ?string $token): void
    {
        $stmt = $this->connection->pdo()
            ->prepare('UPDATE eventos SET token_convite = :token WHERE id = :id AND excluido_em IS NULL');
        $stmt->execute(['token' => $token, 'id' => $eventoId]);
    }

    public function todos(): array
    {
        $rows = $this->connection->pdo()
            ->query('SELECT * FROM eventos WHERE excluido_em IS NULL ORDER BY inicio_em DESC')
            ->fetchAll();

        return array_map(fn (array $row): Evento => $this->hidratar($row), $rows);
    }

    public function publicados(): array
    {
        $stmt = $this->connection->pdo()->prepare(
            "SELECT * FROM eventos
              WHERE excluido_em IS NULL AND situacao = 'publicado'
              ORDER BY inicio_em"
        );
        $stmt->execute();
        /** @var list<array<string,mixed>> $rows */
        $rows = $stmt->fetchAll();

        return array_map(fn (array $row): Evento => $this->hidratar($row), $rows);
    }

    public function excluir(int $id): void
    {
        $stmt = $this->connection->pdo()
            ->prepare("UPDATE eventos SET excluido_em = datetime('now') WHERE id = ? AND excluido_em IS NULL");
        $stmt->execute([$id]);
    }

    /**
     * @return array<string,mixed>
     */
    private function parametros(Evento $evento): array
    {
        return [
            'titulo' => $evento->titulo(),
            'descricao' => $evento->descricao(),
            'local' => $evento->local(),
            'inicio' => $evento->inicioEm()->format(self::FORMATO_DATA),
            'inscricoes_ate' => $evento->inscricoesAte()?->format(self::FORMATO_DATA),
            'vagas' => $evento->vagas(),
            'taxa_associado' => $evento->taxaAssociado()->centavos(),
            'taxa_convidado' => $evento->taxaConvidado()->centavos(),
            'situacao' => $evento->situacao()->value,
        ];
    }

    /**
     * @param array<string,mixed> $row
     */
    private function hidratar(array $row): Evento
    {
        return new Evento(
            id: (int) $row['id'],
            titulo: (string) $row['titulo'],
            inicioEm: new \DateTimeImmutable((string) $row['inicio_em']),
            taxaAssociado: new Dinheiro((int) $row['taxa_associado']),
            taxaConvidado: new Dinheiro((int) $row['taxa_convidado']),
            descricao: $row['descricao'] !== null ? (string) $row['descricao'] : null,
            local: $row['local'] !== null ? (string) $row['local'] : null,
            inscricoesAte: $row['inscricoes_ate'] !== null
                ? new \DateTimeImmutable((string) $row['inscricoes_ate'])
                : null,
            vagas: $row['vagas'] !== null ? (int) $row['vagas'] : null,
            situacao: SituacaoEvento::from((string) $row['situacao']),
            excluidoEm: $row['excluido_em'] !== null ? (string) $row['excluido_em'] : null,
            tokenConvite: ($row['token_convite'] ?? null) !== null ? (string) $row['token_convite'] : null,
        );
    }
}
