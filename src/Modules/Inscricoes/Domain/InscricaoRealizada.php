<?php

declare(strict_types=1);

namespace Clube\Modules\Inscricoes\Domain;

use Clube\Kernel\Events\DomainEvent;
use Clube\Kernel\Events\Fato;

/**
 * Evento de domínio: uma inscrição foi realizada. Traz a pessoa quando quem inscreveu foi a equipe. Auditado automaticamente
 * (dado pessoal + operação — doc 15 §5).
 */
final readonly class InscricaoRealizada implements DomainEvent
{
    public function __construct(
        public int $inscricaoId,
        public int $eventoId,
        public string $eventoTitulo,
        public string $situacao,
        public ?string $pessoa = null,
    ) {
    }

    public function descricaoAuditoria(): string
    {
        return sprintf(
            'Inscrição%s no evento "%s" foi realizada (situação: %s).',
            $this->pessoa === null ? '' : ' de ' . $this->pessoa,
            $this->eventoTitulo,
            $this->situacao,
        );
    }

    public function fato(): Fato
    {
        return Fato::sobre('Inscreveu', 'Inscrição', $this->inscricaoId, $this->eventoTitulo, '/gestao/eventos/inscricao/' . $this->inscricaoId);
    }
}
