<?php

declare(strict_types=1);

namespace Clube\Modules\Identidade\Domain;

use Clube\Kernel\Events\DomainEvent;
use Clube\Kernel\Events\Fato;

/**
 * Fato: alguém ganhou uma conta.
 */
final readonly class UsuarioCriado implements DomainEvent
{
    public function __construct(
        public int $usuarioId,
        public string $nome,
        public string $acesso,
    ) {
    }

    public function descricaoAuditoria(): string
    {
        return sprintf('Conta criada para %s (%s).', $this->nome, $this->acesso);
    }

    public function fato(): Fato
    {
        return Fato::sobre('Criou conta', 'Usuário', $this->usuarioId, $this->nome, '/gestao/usuarios/' . $this->usuarioId)->sensivel();
    }
}
