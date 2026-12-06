<?php

declare(strict_types=1);

namespace Clube\Kernel\Audit;

use Psr\Log\LoggerInterface;

/**
 * Escreve a trilha de auditoria num destino separado do log comum.
 *
 * ESQUELETO: grava em arquivo próprio (storage/logs/audit.log). No MVP
 * evolui para BANCO separado, imutável (append-only). Ver doc 15.
 */
final class AuditLogger
{
    public function __construct(private readonly LoggerInterface $logger)
    {
    }

    /**
     * @param array<string,mixed> $contexto
     */
    public function registrar(string $descricaoLegivel, array $contexto = []): void
    {
        $this->logger->info($descricaoLegivel, $contexto);
    }
}
