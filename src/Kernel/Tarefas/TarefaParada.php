<?php

declare(strict_types=1);

namespace Clube\Kernel\Tarefas;

/**
 * Uma tarefa que o sistema desistiu de repetir sozinho.
 */
final readonly class TarefaParada
{
    public function __construct(
        public int $id,
        public string $nome,
        public int $tentativas,
        public \DateTimeImmutable $paradaEm,
        public string $erro,
    ) {
    }
}
