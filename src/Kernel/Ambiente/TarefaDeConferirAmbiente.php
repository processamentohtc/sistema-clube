<?php

declare(strict_types=1);

namespace Clube\Kernel\Ambiente;

use Clube\Kernel\Tarefas\NaoAdiantaRepetir;
use Clube\Kernel\Tarefas\Tarefa;

/**
 * Uma vez por dia, em produção: o que estava certo na instalação pode ter mudado.
 */
final class TarefaDeConferirAmbiente implements Tarefa
{
    public function __construct(private readonly ConferenciaDoAmbiente $conferencia)
    {
    }

    public function titulo(): string
    {
        return 'Conferir se o servidor continua bem configurado';
    }

    public function executar(array $dados): void
    {
        $erros = $this->conferencia->erros();
        if ($erros !== []) {
            throw new NaoAdiantaRepetir('Avise o responsável técnico. ' . implode(' ', $erros));
        }
    }
}
