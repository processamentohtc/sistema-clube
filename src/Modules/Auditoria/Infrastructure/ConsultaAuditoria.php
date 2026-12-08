<?php

declare(strict_types=1);

namespace Clube\Modules\Auditoria\Infrastructure;

use Clube\Kernel\Audit\AuditConnection;
use Clube\Kernel\Audit\AuditStore;
use Clube\Shared\Pagina;
use Clube\Shared\TextoDeBusca;

/**
 * Leitura (somente leitura) da trilha de auditoria. A aplicação NUNCA altera
 * nem apaga a trilha pela interface (doc 15, §4): esta classe só consulta.
 */
final class ConsultaAuditoria
{
    /** Mais do que isto não se lê; e protege o servidor. O filtro por período divide o resto. */
    public const int MAXIMO_EXPORTADO = 5000;

    public function __construct(
        private readonly AuditConnection $connection,
        private readonly AuditStore $store,
    ) {
    }

    /**
     * Do mais recente para o mais antigo.
     *
     * @return Pagina<array<string,mixed>>
     */
    public function procurar(FiltroDaTrilha $filtro, int $pagina): Pagina
    {
        $this->store->garantirEsquema();
        [$onde, $valores] = $this->condicoes($filtro);

        return new Pagina(
            $this->linhas($onde, $valores, Pagina::POR_PAGINA, Pagina::inicio($pagina)),
            $pagina,
            (int) $this->connection->db()->fetchOne('SELECT COUNT(*) FROM registros_auditoria' . $onde, $valores),
        );
    }

    /**
     * @return list<array<string,mixed>> no máximo MAXIMO_EXPORTADO
     */
    public function exportar(FiltroDaTrilha $filtro): array
    {
        $this->store->garantirEsquema();

        return $this->linhas(...[...$this->condicoes($filtro), self::MAXIMO_EXPORTADO, 0]);
    }

    /**
     * @return array<string,mixed>|null
     */
    public function porId(int $id): ?array
    {
        $this->store->garantirEsquema();

        return $this->linhas(' WHERE id = ?', [$id], 1, 0)[0] ?? null;
    }

    /**
     * @return array{feita_em:\DateTimeImmutable, integra:bool, conferidos:int, problema:?string}|null
     */
    public function ultimaConferencia(): ?array
    {
        $linha = $this->connection->db()->fetchAssociative('SELECT * FROM trilha_conferencias ORDER BY id DESC LIMIT 1');

        return $linha === false ? null : [
            'feita_em' => new \DateTimeImmutable((string) $linha['feita_em']),
            'integra' => (bool) $linha['integra'],
            'conferidos' => (int) $linha['conferidos'],
            'problema' => $linha['problema'] !== null ? (string) $linha['problema'] : null,
        ];
    }

    /**
     * @return array{string, list<string|int>}
     */
    private function condicoes(FiltroDaTrilha $filtro): array
    {
        $condicoes = [];
        $valores = [];
        if ($filtro->termo !== '') {
            $condicoes[] = "busca LIKE ? ESCAPE '!'";
            $valores[] = TextoDeBusca::trecho($filtro->termo);
        }
        // A trilha está em UTC, sempre no mesmo formato: compara-se como texto.
        $utc = static fn (\DateTimeImmutable $quando): string => $quando->setTimezone(new \DateTimeZone('UTC'))->format(DATE_ATOM);
        if ($filtro->de !== null) {
            $condicoes[] = 'ocorrido_em >= ?';
            $valores[] = $utc($filtro->de);
        }
        if ($filtro->ate !== null) {
            $condicoes[] = 'ocorrido_em < ?';
            $valores[] = $utc($filtro->ate->modify('+1 day'));
        }
        if ($filtro->modulo !== '') {
            $condicoes[] = 'modulo = ?';
            $valores[] = $filtro->modulo;
        }
        if ($filtro->sensivel) {
            $condicoes[] = 'sensivel = TRUE';
        }
        if ($filtro->deUmRegistro()) {
            $condicoes[] = 'registro_tipo = ? AND registro_id = ?';
            array_push($valores, $filtro->tipo, $filtro->registro);
        }

        return [$condicoes === [] ? '' : ' WHERE ' . implode(' AND ', $condicoes), $valores];
    }

    /**
     * @param list<string|int> $valores
     * @return list<array<string,mixed>>
     */
    private function linhas(string $onde, array $valores, int $quantas, int $pular): array
    {
        return array_map(static function (array $linha): array {
            $linha['ocorrido_em'] = new \DateTimeImmutable((string) $linha['ocorrido_em']);
            $linha['sensivel'] = (bool) $linha['sensivel'];
            $linha['mudancas'] = $linha['mudancas'] === null ? [] : json_decode((string) $linha['mudancas'], true, 8, JSON_THROW_ON_ERROR);

            return $linha;
        }, $this->connection->db()->fetchAllAssociative(
            sprintf('SELECT * FROM registros_auditoria%s ORDER BY id DESC LIMIT %d OFFSET %d', $onde, $quantas, $pular),
            $valores,
        ));
    }
}
