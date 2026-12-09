<?php

declare(strict_types=1);

/**
 * Processo separado do FilaTest: faz tudo o que conseguir pegar e diz o que fez.
 */

use Clube\Kernel\Config\Config;
use Clube\Kernel\Database\Connection;
use Clube\Kernel\Support\Relogio;
use Clube\Kernel\Tarefas\Fila;

require dirname(__DIR__, 3) . '/vendor/autoload.php';

/** @var array{dsn:string, user:string, pass:string} $banco */
$banco = json_decode((string) getenv('FILA_BANCO'), true, 8, JSON_THROW_ON_ERROR);
$fila = new Fila(new Connection(new Config(['database' => $banco], dirname(__DIR__, 3))), new Relogio());

while (($tarefa = $fila->reservar(['a'])) !== null) {
    usleep(2000);
    echo $tarefa->dados['numero'], ' ';
    $fila->concluir($tarefa);
}
