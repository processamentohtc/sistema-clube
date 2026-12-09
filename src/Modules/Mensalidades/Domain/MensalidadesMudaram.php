<?php

declare(strict_types=1);

namespace Clube\Modules\Mensalidades\Domain;

use Clube\Kernel\Events\DomainEvent;
use Clube\Kernel\Events\Fato;

/**
 * Evento de domínio: a situação de um associado no sistema de mensalidades é outra. Conferir e
 * encontrar a mesma não gera evento.
 */
final readonly class MensalidadesMudaram implements DomainEvent
{
    public function __construct(
        public int $associadoId,
        public string $nome,
        public SituacaoDasMensalidades $antes,
        public SituacaoDasMensalidades $depois,
    ) {
    }

    public function descricaoAuditoria(): string
    {
        return sprintf('Situação das mensalidades de %s mudou no sistema financeiro.', $this->nome);
    }

    public function fato(): Fato
    {
        return Fato::sobre('Recebeu situação', 'Associado', $this->associadoId, $this->nome, '/associados/' . $this->associadoId)
            ->mudando(['Mensalidades' => $this->antes->rotulo()], ['Mensalidades' => $this->depois->rotulo()]);
    }
}
