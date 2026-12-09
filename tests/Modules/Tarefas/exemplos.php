<?php

declare(strict_types=1);

return [
    'POST /gestao/tarefas/{id:\d+}/repetir' => ['admin@clube.test', []],
    'POST /gestao/tarefas/{id:\d+}/descartar' => ['admin@clube.test', ['justificativa' => 'O problema foi resolvido por fora.']],
];
