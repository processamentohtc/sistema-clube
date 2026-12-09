<?php

declare(strict_types=1);

namespace Clube\Kernel\Backup;

use Clube\Kernel\Tarefas\Tarefa;

/**
 * Uma vez por dia. Se falhar, a fila tenta de novo e, por fim, avisa o administrador.
 */
final class TarefaDeBackup implements Tarefa
{
    public function __construct(
        private readonly Backup $backup,
        private readonly PastaDeBackups $pasta,
    ) {
    }

    public function titulo(): string
    {
        return 'Fazer o backup do dia';
    }

    public function executar(array $dados): void
    {
        $this->backup->fazer($this->pasta->caminho());
        $this->pasta->limpar();
    }
}
