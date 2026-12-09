<?php

declare(strict_types=1);

namespace Clube\Modules\Identidade\Domain;

use Clube\Kernel\Events\DomainEvent;
use Clube\Kernel\Events\Fato;

/**
 * Fato: alguém gerou um link para outra pessoa criar a senha. Enviado por e-mail, nem quem
 * gerou o conhece.
 */
final readonly class LinkDeSenhaGerado implements DomainEvent
{
    public function __construct(
        public int $usuarioId,
        public string $nome,
        public bool $porEmail = false,
    ) {
    }

    public function descricaoAuditoria(): string
    {
        return sprintf('Link para criar a senha gerado para %s%s.', $this->nome, $this->porEmail ? ' e enviado por e-mail' : '');
    }

    public function fato(): Fato
    {
        return Fato::sobre('Gerou link de senha', 'Usuário', $this->usuarioId, $this->nome, '/gestao/usuarios/' . $this->usuarioId)->sensivel();
    }
}
