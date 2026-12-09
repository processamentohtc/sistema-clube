<?php

declare(strict_types=1);

namespace Clube\Kernel\Audit;

use Clube\Kernel\Tarefas\Tarefa;

/**
 * Uma vez por mês. Nunca descarta uma trilha que não confere ({@see GuardaDaTrilha}).
 */
final class TarefaDeDescartar implements Tarefa
{
    public function __construct(private readonly GuardaDaTrilha $guarda)
    {
    }

    public function titulo(): string
    {
        return 'Descartar os registros de auditoria que passaram do prazo';
    }

    public function executar(array $dados): void
    {
        $this->guarda->descartarVencidos();
    }
}
