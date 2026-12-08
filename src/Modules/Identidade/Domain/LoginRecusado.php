<?php

declare(strict_types=1);

namespace Clube\Modules\Identidade\Domain;

use Clube\Kernel\Events\DomainEvent;
use Clube\Kernel\Events\Fato;

/**
 * Evento de domínio: a prova apresentada não confere. Não guarda o que foi digitado:
 * é comum a senha ir parar no campo do e-mail. A conta só aparece se existir.
 */
final readonly class LoginRecusado implements DomainEvent
{
    public function __construct(
        public ?int $usuarioId,
        public ?string $nome,
        public string $meio,
    ) {
    }

    public function descricaoAuditoria(): string
    {
        return $this->nome !== null
            ? sprintf('Tentativa de entrar na conta de %s foi recusada (%s).', $this->nome, $this->meio)
            : sprintf('Tentativa de entrar em uma conta não reconhecida foi recusada (%s).', $this->meio);
    }

    public function fato(): Fato
    {
        return Fato::sobre(
            'Entrada recusada',
            'Usuário',
            $this->usuarioId,
            $this->nome ?? 'Conta não reconhecida',
            $this->usuarioId === null ? null : '/gestao/usuarios/' . $this->usuarioId,
        );
    }
}
