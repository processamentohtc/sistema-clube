<?php

declare(strict_types=1);

namespace Clube\Modules\Identidade\Domain;

use Clube\Kernel\Events\DomainEvent;
use Clube\Kernel\Events\Fato;

/**
 * Fato: alguém disse que esqueceu a senha desta conta, e o link foi para o e-mail dela.
 */
final readonly class SenhaNovaPedida implements DomainEvent
{
    public function __construct(
        public int $usuarioId,
        public string $nome,
    ) {
    }

    public function descricaoAuditoria(): string
    {
        return sprintf('Link para criar outra senha enviado ao e-mail de %s, a pedido na tela de entrar.', $this->nome);
    }

    public function fato(): Fato
    {
        return Fato::sobre('Pediu senha nova', 'Usuário', $this->usuarioId, $this->nome, '/gestao/usuarios/' . $this->usuarioId)->sensivel();
    }
}
