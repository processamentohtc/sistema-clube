<?php

declare(strict_types=1);

namespace Clube\Kernel\Audit;

use Psr\Log\LoggerInterface;

/**
 * Reserva da trilha: um arquivo próprio (storage/logs/audit.log), usado SÓ quando o banco de
 * auditoria falha. Copiar tudo para cá deixaria dados pessoais fora do prazo de guarda.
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
        $this->logger->error($descricaoLegivel, $contexto);
    }
}
