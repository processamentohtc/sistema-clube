<?php

declare(strict_types=1);

namespace Clube\Modules\Tarefas\Application;

use Clube\Kernel\Events\EventDispatcher;
use Clube\Kernel\Tarefas\Fila;
use Clube\Kernel\Tarefas\RegistroDeTarefas;
use Clube\Modules\Tarefas\Domain\TarefaResolvida;
use Clube\Shared\Justificativa;

/**
 * Caso de uso: decidir o que fazer com uma tarefa que o sistema desistiu de repetir.
 */
final class ResolverTarefa
{
    public function __construct(
        private readonly Fila $fila,
        private readonly RegistroDeTarefas $registro,
        private readonly EventDispatcher $events,
    ) {
    }

    public function repetir(int $id): void
    {
        $titulo = $this->titulo($id);
        if ($this->fila->repetir($id)) {
            $this->events->dispatch(new TarefaResolvida($id, $titulo));
        }
    }

    public function descartar(int $id, string $justificativa): void
    {
        $motivo = new Justificativa($justificativa);
        $titulo = $this->titulo($id);
        if ($this->fila->descartar($id)) {
            $this->events->dispatch(new TarefaResolvida($id, $titulo, $motivo->valor));
        }
    }

    private function titulo(int $id): string
    {
        $tarefa = $this->fila->parada($id) ?? throw new \DomainException('Esta tarefa não está mais parada.');

        return $this->registro->titulo($tarefa->nome);
    }
}
