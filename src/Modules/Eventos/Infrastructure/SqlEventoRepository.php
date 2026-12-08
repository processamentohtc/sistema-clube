<?php

declare(strict_types=1);

namespace Clube\Modules\Eventos\Infrastructure;

use Clube\Kernel\Database\Carimbo;
use Clube\Kernel\Database\Connection;
use Clube\Kernel\Support\Relogio;
use Clube\Modules\Eventos\Domain\Evento;
use Clube\Modules\Eventos\Domain\EventoRepository;
use Clube\Modules\Eventos\Domain\PeriodoDeEventos;
use Clube\Modules\Eventos\Domain\SituacaoEvento;
use Clube\Shared\Dinheiro;
use Clube\Shared\Pagina;
use Clube\Shared\TextoDeBusca;
use Psr\Clock\ClockInterface;

/**
 * Repositório de Evento (data-mapper manual). Início e prazo são gravados na hora
 * do clube, como digitados; a taxa, em centavos.
 */
final class SqlEventoRepository implements EventoRepository
{
    private const string HORA_DO_CLUBE = 'Y-m-d H:i:s';

    public function __construct(
        private readonly Connection $connection,
        private readonly ClockInterface $relogio = new Relogio(),
    ) {
    }

    public function salvar(Evento $evento): int
    {
        $db = $this->connection->db();
        $id = $evento->id();

        if ($id === null) {
            $db->insert('eventos', $this->colunas($evento) + [
                'criado_em' => Carimbo::gravar($this->relogio->now()),
            ]);
            $id = (int) $db->lastInsertId();
            $evento->defineId($id);

            return $id;
        }

        if ($this->porId($id) !== null) { // excluído não volta por uma edição
            $db->update('eventos', $this->colunas($evento), ['id' => $id]);
        }

        return $id;
    }

    public function porId(int $id): ?Evento
    {
        return $this->um('SELECT * FROM eventos WHERE id = ? AND excluido_em IS NULL', $id);
    }

    public function porToken(string $token): ?Evento
    {
        return $this->um('SELECT * FROM eventos WHERE token_convite = ? AND excluido_em IS NULL', $token);
    }

    public function definirTokenConvite(int $eventoId, ?string $token): void
    {
        $this->connection->db()->executeStatement(
            'UPDATE eventos SET token_convite = ? WHERE id = ? AND excluido_em IS NULL',
            [$token, $eventoId],
        );
    }

    public function todos(): array
    {
        return $this->varios('SELECT * FROM eventos WHERE excluido_em IS NULL ORDER BY inicio_em DESC, id DESC');
    }

    public function procurar(string $termo, PeriodoDeEventos $periodo, \DateTimeImmutable $agora, int $pagina): Pagina
    {
        [$quando, $ordem] = match ($periodo) {
            PeriodoDeEventos::Proximos => [' AND inicio_em >= ?', 'inicio_em, id'],
            PeriodoDeEventos::Anteriores => [' AND inicio_em < ?', 'inicio_em DESC, id DESC'],
            PeriodoDeEventos::Todos => ['', 'inicio_em DESC, id DESC'],
        };
        $onde = "FROM eventos WHERE excluido_em IS NULL AND busca LIKE ? ESCAPE '!'" . $quando;
        $valores = [TextoDeBusca::trecho($termo)];
        if ($quando !== '') { // o de hoje ainda é próximo, mesmo que já tenha começado
            $valores[] = $agora->setTimezone(new \DateTimeZone(date_default_timezone_get()))->setTime(0, 0)->format(self::HORA_DO_CLUBE);
        }
        $db = $this->connection->db();

        return new Pagina(
            array_map($this->hidratar(...), $db->fetchAllAssociative(
                sprintf('SELECT * %s ORDER BY %s LIMIT %d OFFSET %d', $onde, $ordem, Pagina::POR_PAGINA, Pagina::inicio($pagina)),
                $valores,
            )),
            $pagina,
            (int) $db->fetchOne('SELECT COUNT(*) ' . $onde, $valores),
        );
    }

    public function publicados(): array
    {
        return $this->varios(
            "SELECT * FROM eventos WHERE excluido_em IS NULL AND situacao = 'publicado' ORDER BY inicio_em, id"
        );
    }

    public function excluir(int $id): void
    {
        $this->connection->db()->executeStatement(
            'UPDATE eventos SET excluido_em = ? WHERE id = ? AND excluido_em IS NULL',
            [Carimbo::gravar($this->relogio->now()), $id],
        );
    }

    private function um(string $sql, int|string $valor): ?Evento
    {
        $row = $this->connection->db()->fetchAssociative($sql, [$valor]);

        return $row === false ? null : $this->hidratar($row);
    }

    /**
     * @return list<Evento>
     */
    private function varios(string $sql): array
    {
        return array_map(
            fn (array $row): Evento => $this->hidratar($row),
            $this->connection->db()->fetchAllAssociative($sql),
        );
    }

    /**
     * @return array<string,int|string|null>
     */
    private function colunas(Evento $evento): array
    {
        return [
            'titulo' => $evento->titulo(),
            'busca' => TextoDeBusca::de($evento->titulo(), (string) $evento->local()),
            'descricao' => $evento->descricao(),
            'local' => $evento->local(),
            'inicio_em' => $evento->inicioEm()->format(self::HORA_DO_CLUBE),
            'inscricoes_ate' => $evento->inscricoesAte()?->format(self::HORA_DO_CLUBE),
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
            tokenConvite: $row['token_convite'] !== null ? (string) $row['token_convite'] : null,
        );
    }
}
