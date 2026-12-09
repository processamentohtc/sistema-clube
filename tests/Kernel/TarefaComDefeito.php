<?php

declare(strict_types=1);

namespace Clube\Tests\Kernel;

use Clube\Kernel\Tarefas\Tarefa;

final class TarefaComDefeito implements Tarefa
{
    public function titulo(): string
    {
        return 'Dar errado';
    }

    public function executar(array $dados): void
    {
        throw new \RuntimeException('quebrou');
    }
}
