<?php

declare(strict_types=1);

namespace Clube\Kernel\Tarefas;

/**
 * Uma tarefa que este processo está fazendo.
 */
final readonly class TarefaReservada
{
    /**
     * @param array<string,mixed> $dados
     * @param int $tentativa a partir de 1. Diz também de quem é a reserva: se outro processo
     *        assumiu a tarefa depois, o número mudou, e este não pode mais concluí-la
     */
    public function __construct(
        public int $id,
        public string $nome,
        public array $dados,
        public int $tentativa,
    ) {
    }
}
