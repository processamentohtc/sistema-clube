<?php

declare(strict_types=1);

namespace Clube\Tests\Kernel;

use Clube\Kernel\Tarefas\Tarefa;

final class TarefaBoa implements Tarefa
{
    public function __construct(private readonly \Closure $anotar)
    {
    }

    public function titulo(): string
    {
        return 'Dar certo';
    }

    public function executar(array $dados): void
    {
        ($this->anotar)();
    }
}
