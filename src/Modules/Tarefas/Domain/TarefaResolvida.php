<?php

declare(strict_types=1);

namespace Clube\Modules\Tarefas\Domain;

use Clube\Kernel\Events\DomainEvent;
use Clube\Kernel\Events\Fato;

/**
 * Evento de domínio: alguém mandou repetir uma tarefa parada ou desistiu dela, com o motivo.
 */
final readonly class TarefaResolvida implements DomainEvent
{
    public function __construct(
        public int $tarefaId,
        public string $titulo,
        public ?string $motivoDoDescarte = null,
    ) {
    }

    public function descricaoAuditoria(): string
    {
        return sprintf('Tarefa automática "%s" foi %s.', $this->titulo, $this->motivoDoDescarte === null ? 'posta para rodar de novo' : 'descartada sem ser feita');
    }

    public function fato(): Fato
    {
        $fato = Fato::sobre($this->motivoDoDescarte === null ? 'Repetiu' : 'Descartou', 'Tarefa', $this->tarefaId, $this->titulo, '/gestao/tarefas');

        return $this->motivoDoDescarte === null ? $fato : $fato->porque($this->motivoDoDescarte)->sensivel();
    }
}
