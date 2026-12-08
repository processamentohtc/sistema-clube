<?php

declare(strict_types=1);

namespace Clube\Modules\Pagamentos\Infrastructure;

use Clube\Kernel\Database\Carimbo;
use Clube\Kernel\Database\Connection;
use Clube\Kernel\Support\Relogio;
use Clube\Modules\Pagamentos\Domain\Cobranca;
use Clube\Modules\Pagamentos\Domain\Pagamento;
use Clube\Modules\Pagamentos\Domain\PagamentoRepository;
use Clube\Modules\Pagamentos\Domain\SituacaoPagamento;
use Clube\Shared\Dinheiro;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Psr\Clock\ClockInterface;

/**
 * Repositório de Pagamento. A condição de cada UPDATE garante as transições
 * permitidas mesmo com avisos simultâneos. A coluna em_aberto_de repete a inscrição
 * enquanto a cobrança aguarda e não aceita repetição: nunca há duas em aberto.
 */
final class SqlPagamentoRepository implements PagamentoRepository
{
    public function __construct(
        private readonly Connection $connection,
        private readonly ClockInterface $relogio = new Relogio(),
    ) {
    }

    public function abrir(Pagamento $pagamento): Pagamento
    {
        try {
            $this->connection->db()->insert('pagamentos', [
                'inscricao_id' => $pagamento->inscricaoId,
                'em_aberto_de' => $pagamento->inscricaoId,
                'referencia' => $pagamento->referencia,
                'valor' => $pagamento->valor->centavos(),
                'situacao' => SituacaoPagamento::Aguardando->value,
                'provedor' => $pagamento->provedor,
                'criado_em' => Carimbo::gravar($this->relogio->now()),
            ]);
        } catch (UniqueConstraintViolationException) {
            // Outra requisição abriu primeiro: vale a dela.
        }

        return $this->emAbertoDaInscricao($pagamento->inscricaoId)
            ?? throw new \RuntimeException('A cobrança não pôde ser gravada.');
    }

    public function emAbertoDaInscricao(int $inscricaoId): ?Pagamento
    {
        return $this->um('SELECT * FROM pagamentos WHERE em_aberto_de = ?', $inscricaoId);
    }

    public function ultimoDaInscricao(int $inscricaoId): ?Pagamento
    {
        return $this->um('SELECT * FROM pagamentos WHERE inscricao_id = ? ORDER BY id DESC LIMIT 1', $inscricaoId);
    }

    public function porReferencia(string $referencia): ?Pagamento
    {
        return $this->um('SELECT * FROM pagamentos WHERE referencia = ?', $referencia);
    }

    public function doEvento(int $eventoId): array
    {
        $rows = $this->connection->db()->fetchAllAssociative(
            'SELECT p.* FROM pagamentos p
               JOIN inscricoes i ON i.id = p.inscricao_id
              WHERE i.evento_id = ?
              ORDER BY p.id',
            [$eventoId],
        );

        return array_map(fn (array $row): Pagamento => $this->hidratar($row), $rows);
    }

    public function registrarCobranca(string $referencia, Cobranca $cobranca): void
    {
        $this->connection->db()->update(
            'pagamentos',
            ['id_externo' => $cobranca->idExterno, 'url_pagamento' => $cobranca->urlPagamento],
            ['referencia' => $referencia],
        );
    }

    public function marcarPago(string $referencia): bool
    {
        return $this->mudou(
            "UPDATE pagamentos SET situacao = 'pago', em_aberto_de = NULL, pago_em = ?
              WHERE referencia = ? AND situacao <> 'pago'",
            [Carimbo::gravar($this->relogio->now()), $referencia],
        );
    }

    public function marcarRecusado(string $referencia): bool
    {
        return $this->mudou(
            "UPDATE pagamentos SET situacao = 'recusado', em_aberto_de = NULL
              WHERE referencia = ? AND situacao = 'aguardando'",
            [$referencia],
        );
    }

    public function cancelarEmAberto(int $inscricaoId): bool
    {
        return $this->mudou(
            "UPDATE pagamentos SET situacao = 'cancelado', em_aberto_de = NULL WHERE em_aberto_de = ?",
            [$inscricaoId],
        );
    }

    /**
     * @param list<int|string> $parametros
     */
    private function mudou(string $sql, array $parametros): bool
    {
        return (int) $this->connection->db()->executeStatement($sql, $parametros) > 0;
    }

    private function um(string $sql, int|string $valor): ?Pagamento
    {
        $row = $this->connection->db()->fetchAssociative($sql, [$valor]);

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
            criadoEm: Carimbo::ler($row['criado_em']),
            pagoEm: Carimbo::ler($row['pago_em']),
        );
    }
}
