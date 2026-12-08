<?php

declare(strict_types=1);

namespace Clube\Modules\Identidade\Domain;

use Clube\Kernel\Events\DomainEvent;
use Clube\Kernel\Events\Fato;

/**
 * Fato: a pessoa usou o link e criou a senha.
 */
final readonly class SenhaCriadaPorLink implements DomainEvent
{
    public function __construct(
        public int $usuarioId,
        public string $nome,
    ) {
    }

    public function descricaoAuditoria(): string
    {
        return sprintf('%s criou uma senha nova pelo link recebido. As sessões abertas foram encerradas.', $this->nome);
    }

    public function fato(): Fato
    {
        return Fato::sobre('Criou a senha', 'Usuário', $this->usuarioId, $this->nome, '/gestao/usuarios/' . $this->usuarioId)->sensivel();
    }
}
