<?php

declare(strict_types=1);

namespace Clube\Modules\Identidade\Domain;

use Clube\Kernel\Events\DomainEvent;

/**
 * Evento de domínio: e-mail ou senha não conferem. Não guarda o que foi digitado: é
 * comum a senha ir parar no campo do e-mail. A conta só aparece se existir.
 */
final readonly class LoginRecusado implements DomainEvent
{
    public function __construct(public ?string $nome)
    {
    }

    public function descricaoAuditoria(): string
    {
        return $this->nome !== null
            ? sprintf('Tentativa de entrar na conta de %s foi recusada.', $this->nome)
            : 'Tentativa de entrar em uma conta não reconhecida foi recusada.';
    }
}
