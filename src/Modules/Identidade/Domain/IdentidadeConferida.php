<?php

declare(strict_types=1);

namespace Clube\Modules\Identidade\Domain;

use Clube\Kernel\Events\DomainEvent;
use Clube\Kernel\Events\Fato;

/**
 * Evento de domínio: pediu-se que a pessoa confirmasse ser ela mesma antes de uma ação.
 */
final readonly class IdentidadeConferida implements DomainEvent
{
    public function __construct(
        public int $usuarioId,
        public string $nome,
        public string $acao,
        public string $meio,
        public bool $confirmada,
    ) {
    }

    public function descricaoAuditoria(): string
    {
        return $this->confirmada
            ? sprintf('%s confirmou a própria identidade para %s (%s).', $this->nome, $this->acao, $this->meio)
            : sprintf('A identidade de %s não foi confirmada para %s (%s).', $this->nome, $this->acao, $this->meio);
    }

    public function fato(): Fato
    {
        return Fato::sobre($this->confirmada ? 'Confirmou a identidade' : 'Identidade não confirmada', 'Usuário', $this->usuarioId, $this->nome, '/gestao/usuarios/' . $this->usuarioId);
    }
}
