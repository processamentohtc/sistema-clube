<?php

declare(strict_types=1);

use Clube\Kernel\Tarefas\Fila;
use Clube\Kernel\Tarefas\NaoAdiantaRepetir;
use Psr\Container\ContainerInterface;

/**
 * Uma tarefa parada, de número 1.
 */
return static function (ContainerInterface $c): array {
    $fila = $c->get(Fila::class);
    $fila->acrescentar('exemplo.parada');
    $tarefa = $fila->reservar(['exemplo.parada']);
    if ($tarefa !== null) {
        $fila->falhar($tarefa, new NaoAdiantaRepetir('O outro sistema mudou de endereço.'));
    }

    return [];
};
