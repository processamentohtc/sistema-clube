<?php

declare(strict_types=1);

namespace Clube\Modules\Identidade\Domain;

use Clube\Kernel\Events\DomainEvent;
use Clube\Kernel\Events\Fato;

/**
 * Fato: alguém ganhou ou perdeu o acesso total.
 */
final readonly class AdministradorMudou implements DomainEvent
{
    public function __construct(
        public int $usuarioId,
        public string $nome,
        public bool $administrador,
    ) {
    }

    public function descricaoAuditoria(): string
    {
        return sprintf($this->administrador ? '%s passou a ser administrador, com acesso total.' : '%s deixou de ser administrador.', $this->nome);
    }

    public function fato(): Fato
    {
        return Fato::sobre($this->administrador ? 'Deu acesso total' : 'Retirou acesso total', 'Usuário', $this->usuarioId, $this->nome, '/gestao/usuarios/' . $this->usuarioId)->sensivel();
    }
}
