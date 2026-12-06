<?php

declare(strict_types=1);

namespace Clube\Modules\Auditoria\Infrastructure;

use Clube\Kernel\Audit\AuditConnection;
use Throwable;

/**
 * Leitura (somente leitura) da trilha de auditoria. A aplicação NUNCA altera
 * nem apaga a trilha pela interface (doc 15, §4): esta classe só consulta.
 */
final class ConsultaAuditoria
{
    public function __construct(private readonly AuditConnection $connection)
    {
    }

    /**
     * @param array{usuario?:?string, modulo?:?string, tipo?:?string} $filtros
     * @return list<array<string,mixed>>
     */
    public function recentes(array $filtros = [], int $limite = 200): array
    {
        $condicoes = [];
        $parametros = [];

        if (($filtros['usuario'] ?? '') !== '') {
            $condicoes[] = 'usuario LIKE :usuario';
            $parametros['usuario'] = '%' . $filtros['usuario'] . '%';
        }
        if (($filtros['modulo'] ?? '') !== '') {
            $condicoes[] = 'modulo = :modulo';
            $parametros['modulo'] = $filtros['modulo'];
        }
        if (($filtros['tipo'] ?? '') !== '') {
            $condicoes[] = 'tipo = :tipo';
            $parametros['tipo'] = $filtros['tipo'];
        }

        $where = $condicoes === [] ? '' : ' WHERE ' . implode(' AND ', $condicoes);
        $limite = max(1, min($limite, 1000));

        try {
            $stmt = $this->connection->pdo()->prepare(
                'SELECT * FROM registros_auditoria' . $where . ' ORDER BY id DESC LIMIT ' . $limite
            );
            $stmt->execute($parametros);

            /** @var list<array<string,mixed>> $linhas */
            $linhas = $stmt->fetchAll();

            return $linhas;
        } catch (Throwable) {
            // Banco de auditoria ainda sem esquema (nenhum registro): nada a mostrar.
            return [];
        }
    }

    /**
     * @return list<string> módulos distintos presentes na trilha (para filtro).
     */
    public function modulos(): array
    {
        try {
            $linhas = $this->connection->pdo()
                ->query('SELECT DISTINCT modulo FROM registros_auditoria WHERE modulo IS NOT NULL ORDER BY modulo')
                ->fetchAll(\PDO::FETCH_COLUMN);

            /** @var list<string> $linhas */
            return $linhas;
        } catch (Throwable) {
            return [];
        }
    }
}
