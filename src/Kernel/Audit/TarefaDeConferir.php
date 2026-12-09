<?php

declare(strict_types=1);

namespace Clube\Kernel\Audit;

use Clube\Kernel\Tarefas\NaoAdiantaRepetir;
use Clube\Kernel\Tarefas\Tarefa;

/**
 * Uma vez por dia. Se a trilha não confere, a equipe é avisada.
 */
final class TarefaDeConferir implements Tarefa
{
    public function __construct(private readonly ConferenciaDaTrilha $conferencia)
    {
    }

    public function titulo(): string
    {
        return 'Conferir se a auditoria foi adulterada';
    }

    public function executar(array $dados): void
    {
        $resultado = $this->conferencia->conferir();
        if (!$resultado->integra()) {
            throw new NaoAdiantaRepetir('A trilha não confere. ' . $resultado->problema);
        }
    }
}
