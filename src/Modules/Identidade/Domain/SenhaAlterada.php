<?php

declare(strict_types=1);

namespace Clube\Modules\Identidade\Domain;

use Clube\Kernel\Events\DomainEvent;
use Clube\Kernel\Events\Fato;

/**
 * Evento de domínio: a pessoa trocou a própria senha.
 */
final readonly class SenhaAlterada implements DomainEvent
{
    public function __construct(
        public int $usuarioId,
        public string $nome,
    ) {
    }

    public function descricaoAuditoria(): string
    {
        return sprintf('%s trocou a própria senha. As sessões abertas em outros aparelhos foram encerradas.', $this->nome);
    }

    public function fato(): Fato
    {
        return Fato::sobre('Trocou a senha', 'Usuário', $this->usuarioId, $this->nome, '/gestao/usuarios/' . $this->usuarioId)->sensivel();
    }
}
