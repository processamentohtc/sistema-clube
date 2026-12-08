<?php

declare(strict_types=1);

namespace Clube\Modules\Identidade\Domain;

use Clube\Kernel\Events\DomainEvent;

/**
 * Fato: alguém com acesso ao servidor criou uma conta de administrador.
 */
final readonly class AdministradorCriado implements DomainEvent
{
    public function __construct(public string $nome)
    {
    }

    public function descricaoAuditoria(): string
    {
        return sprintf('Conta de administrador criada para %s, pela linha de comando do servidor.', $this->nome);
    }
}
