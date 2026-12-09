<?php

declare(strict_types=1);

namespace Clube\Kernel\Tarefas;

/**
 * A tarefa só vai dar certo depois que alguém resolver algo. A mensagem é para essa pessoa.
 */
final class NaoAdiantaRepetir extends \RuntimeException
{
}
