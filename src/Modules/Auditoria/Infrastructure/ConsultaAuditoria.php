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
            // Sem diferenciar maiúsculas, em qualquer banco.
            $condicoes[] = 'LOWER(usuario) LIKE ?';
            $parametros[] = '%' . mb_strtolower((string) $filtros['usuario']) . '%';
        }
        if (($filtros['modulo'] ?? '') !== '') {
            $condicoes[] = 'modulo = ?';
            $parametros[] = $filtros['modulo'];
        }
        if (($filtros['tipo'] ?? '') !== '') {
            $condicoes[] = 'tipo = ?';
            $parametros[] = $filtros['tipo'];
        }

        $where = $condicoes === [] ? '' : ' WHERE ' . implode(' AND ', $condicoes);
        $limite = max(1, min($limite, 1000));

        try {
            return $this->connection->db()->fetchAllAssociative(
                'SELECT * FROM registros_auditoria' . $where . ' ORDER BY id DESC LIMIT ' . $limite,
                $parametros,
            );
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
            return array_map('strval', $this->connection->db()->fetchFirstColumn(
                'SELECT DISTINCT modulo FROM registros_auditoria WHERE modulo IS NOT NULL ORDER BY modulo'
            ));
        } catch (Throwable) {
            return [];
        }
    }
}
