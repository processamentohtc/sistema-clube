<?php

declare(strict_types=1);

namespace Clube\Kernel\Audit;

use Clube\Kernel\Config\Config;
use Clube\Kernel\Database\Connection;

/**
 * Conexão com o banco de AUDITORIA, separado do operacional (doc 15, §4).
 * É um tipo próprio para o container injetar a conexão certa na trilha, sem
 * confundir com o banco do dia a dia. Usa o bloco de config 'auditoria'.
 */
final class AuditConnection extends Connection
{
    public function __construct(Config $config)
    {
        parent::__construct($config, 'auditoria');
    }
}
