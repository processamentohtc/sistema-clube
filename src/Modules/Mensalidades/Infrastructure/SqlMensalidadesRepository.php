<?php

declare(strict_types=1);

namespace Clube\Modules\Mensalidades\Infrastructure;

use Clube\Kernel\Database\Carimbo;
use Clube\Kernel\Database\Connection;
use Clube\Modules\Mensalidades\Domain\MensalidadesRepository;
use Clube\Modules\Mensalidades\Domain\SituacaoConferida;
use Clube\Modules\Mensalidades\Domain\SituacaoDasMensalidades;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;

final class SqlMensalidadesRepository implements MensalidadesRepository
{
    public function __construct(private readonly Connection $connection)
    {
    }

    public function de(int $associadoId): ?SituacaoConferida
    {
        $linha = $this->connection->db()->fetchAssociative('SELECT * FROM mensalidades WHERE associado_id = ?', [$associadoId]);

        return $linha === false ? null : new SituacaoConferida(
            (int) $linha['associado_id'],
            SituacaoDasMensalidades::from((string) $linha['situacao']),
            Carimbo::ler($linha['conferida_em']) ?? throw new \LogicException('Cópia sem data.'),
            $linha['em_aberto_desde'] !== null ? new \DateTimeImmutable((string) $linha['em_aberto_desde']) : null,
        );
    }

    public function guardar(SituacaoConferida $situacao): bool
    {
        $db = $this->connection->db();
        $quando = Carimbo::gravar($situacao->conferidaEm);
        $colunas = [
            'situacao' => $situacao->situacao->value,
            'em_aberto_desde' => $situacao->emAbertoDesde?->format('Y-m-d'),
            'conferida_em' => $quando,
        ];

        $existente = $db->fetchOne('SELECT conferida_em FROM mensalidades WHERE associado_id = ?', [$situacao->associadoId]);
        if ($existente === false) {
            try {
                $db->transactional(static fn () => $db->insert('mensalidades', ['associado_id' => $situacao->associadoId] + $colunas));

                return true;
            } catch (UniqueConstraintViolationException) {
                // outro processo acabou de criar: segue como alteração
            }
        }

        $db->executeStatement(
            'UPDATE mensalidades SET situacao = ?, em_aberto_desde = ?, conferida_em = ? WHERE associado_id = ? AND conferida_em <= ?',
            [...array_values($colunas), $situacao->associadoId, $quando],
        );

        // O MariaDB não conta linha que ficou igual; a data diz se a nossa valeu.
        return (string) Carimbo::gravarOpcional($this->de($situacao->associadoId)?->conferidaEm) === $quando;
    }

    public function conferidosDesde(\DateTimeImmutable $momento): array
    {
        return array_map(
            intval(...),
            $this->connection->db()->fetchFirstColumn('SELECT associado_id FROM mensalidades WHERE conferida_em >= ?', [Carimbo::gravar($momento)]),
        );
    }

    public function esquecer(int $associadoId): void
    {
        $this->connection->db()->delete('mensalidades', ['associado_id' => $associadoId]);
    }
}
