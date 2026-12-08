<?php

declare(strict_types=1);

namespace Clube\Modules\Identidade\Domain;

use Clube\Kernel\Events\DomainEvent;
use Clube\Kernel\Events\Fato;

/**
 * Fato: os dados ou os papéis de uma conta mudaram.
 */
final readonly class UsuarioAlterado implements DomainEvent
{
    /**
     * @param array<string,?string> $antes
     * @param array<string,?string> $depois
     */
    public function __construct(
        public int $usuarioId,
        public string $nome,
        public array $antes,
        public array $depois,
    ) {
    }

    public function descricaoAuditoria(): string
    {
        return sprintf('Conta de %s foi alterada.', $this->nome);
    }

    public function fato(): Fato
    {
        return Fato::sobre('Alterou conta', 'Usuário', $this->usuarioId, $this->nome, '/gestao/usuarios/' . $this->usuarioId)
            ->mudando($this->antes, $this->depois)
            ->sensivel();
    }
}
