<?php

declare(strict_types=1);

namespace Clube\Modules\Identidade\Domain;

use Clube\Kernel\Events\DomainEvent;
use Clube\Kernel\Events\Fato;

/**
 * Fato: alguém com acesso ao servidor criou uma conta de administrador.
 */
final readonly class AdministradorCriado implements DomainEvent
{
    public function __construct(
        public int $usuarioId,
        public string $nome,
    ) {
    }

    public function descricaoAuditoria(): string
    {
        return sprintf('Conta de administrador criada para %s, pela linha de comando do servidor.', $this->nome);
    }

    public function fato(): Fato
    {
        return Fato::sobre('Criou administrador', 'Usuário', $this->usuarioId, $this->nome, '/gestao/usuarios/' . $this->usuarioId)->sensivel();
    }
}
