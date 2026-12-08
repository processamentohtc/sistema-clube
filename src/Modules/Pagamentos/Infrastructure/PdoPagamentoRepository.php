<?php

declare(strict_types=1);

namespace Clube\Modules\Pagamentos\Infrastructure;

use Clube\Kernel\Database\Connection;
use Clube\Modules\Eventos\Domain\Dinheiro;
use Clube\Modules\Pagamentos\Domain\Cobranca;
use Clube\Modules\Pagamentos\Domain\Pagamento;
use Clube\Modules\Pagamentos\Domain\PagamentoRepository;
use Clube\Modules\Pagamentos\Domain\SituacaoPagamento;

/**
 * Repositório de Pagamento sobre PDO. A condição de cada UPDATE garante as
 * transições permitidas mesmo com avisos simultâneos.
 */
final class PdoPagamentoRepository implements PagamentoRepository
{
    public function __construct(private readonly Connection $connection)
    {
    }

    public function abrir(Pagamento $pagamento): Pagamento
    {
        // O índice único parcial (uma em aberto por inscrição) resolve a corrida.
        $this->executar(
            'INSERT INTO pagamentos (inscricao_id, referencia, valor, situacao, provedor)
             VALUES (:inscricao, :referencia, :valor, :situacao, :provedor)
             ON CONFLICT DO NOTHING',
            [
                'inscricao' => $pagamento->inscricaoId,
                'referencia' => $pagamento->referencia,
                'valor' => $pagamento->valor->centavos(),
                'situacao' => $pagamento->situacao->value,
                'provedor' => $pagamento->provedor,
            ],
        );

        return $this->emAbertoDaInscricao($pagamento->inscricaoId)
            ?? throw new \RuntimeException('A cobrança não pôde ser gravada.');
    }

    public function emAbertoDaInscricao(int $inscricaoId): ?Pagamento
    {
        return $this->um(
            "SELECT * FROM pagamentos WHERE inscricao_id = ? AND situacao = 'aguardando' LIMIT 1",
            $inscricaoId,
        );
    }

    public function ultimoDaInscricao(int $inscricaoId): ?Pagamento
    {
        return $this->um('SELECT * FROM pagamentos WHERE inscricao_id = ? ORDER BY id DESC LIMIT 1', $inscricaoId);
    }

    public function porReferencia(string $referencia): ?Pagamento
    {
        return $this->um('SELECT * FROM pagamentos WHERE referencia = ? LIMIT 1', $referencia);
    }

    public function doEvento(int $eventoId): array
    {
        $stmt = $this->connection->pdo()->prepare(
            'SELECT p.* FROM pagamentos p
               JOIN inscricoes i ON i.id = p.inscricao_id
              WHERE i.evento_id = ?
              ORDER BY p.id'
        );
        $stmt->execute([$eventoId]);
        /** @var list<array<string,mixed>> $rows */
        $rows = $stmt->fetchAll();

        return array_map(fn (array $row): Pagamento => $this->hidratar($row), $rows);
    }

    public function registrarCobranca(string $referencia, Cobranca $cobranca): void
    {
        $this->executar(
            'UPDATE pagamentos SET id_externo = :externo, url_pagamento = :url WHERE referencia = :referencia',
            [
                'externo' => $cobranca->idExterno,
                'url' => $cobranca->urlPagamento,
                'referencia' => $referencia,
            ],
        );
    }

    public function marcarPago(string $referencia): bool
    {
        return $this->executar(
            "UPDATE pagamentos SET situacao = 'pago', pago_em = datetime('now')
              WHERE referencia = :referencia AND situacao <> 'pago'",
            ['referencia' => $referencia],
        );
    }

    public function marcarRecusado(string $referencia): bool
    {
        return $this->executar(
            "UPDATE pagamentos SET situacao = 'recusado'
              WHERE referencia = :referencia AND situacao = 'aguardando'",
            ['referencia' => $referencia],
        );
    }

    public function cancelarEmAberto(int $inscricaoId): bool
    {
        return $this->executar(
            "UPDATE pagamentos SET situacao = 'cancelado'
              WHERE inscricao_id = :inscricao AND situacao = 'aguardando'",
            ['inscricao' => $inscricaoId],
        );
    }

    /**
     * @param array<string,int|string> $parametros
     * @return bool alguma linha mudou?
     */
    private function executar(string $sql, array $parametros): bool
    {
        $stmt = $this->connection->pdo()->prepare($sql);
        $stmt->execute($parametros);

        return $stmt->rowCount() > 0;
    }

    private function um(string $sql, int|string $valor): ?Pagamento
    {
        $stmt = $this->connection->pdo()->prepare($sql);
        $stmt->execute([$valor]);
        $row = $stmt->fetch();

        return $row === false ? null : $this->hidratar($row);
    }

    /**
     * @param array<string,mixed> $row
     */
    private function hidratar(array $row): Pagamento
    {
        return new Pagamento(
            id: (int) $row['id'],
            inscricaoId: (int) $row['inscricao_id'],
            referencia: (string) $row['referencia'],
            valor: new Dinheiro((int) $row['valor']),
            provedor: (string) $row['provedor'],
            situacao: SituacaoPagamento::from((string) $row['situacao']),
            idExterno: $row['id_externo'] !== null ? (string) $row['id_externo'] : null,
            urlPagamento: $row['url_pagamento'] !== null ? (string) $row['url_pagamento'] : null,
            criadoEm: (string) $row['criado_em'],
            pagoEm: $row['pago_em'] !== null ? (string) $row['pago_em'] : null,
        );
    }
}
