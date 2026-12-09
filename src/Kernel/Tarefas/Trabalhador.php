<?php

declare(strict_types=1);

namespace Clube\Kernel\Tarefas;

use Psr\Clock\ClockInterface;
use Psr\Log\LoggerInterface;

/**
 * Faz as tarefas da Fila, uma por vez, até acabarem ou o tempo acabar. Vários podem trabalhar
 * ao mesmo tempo.
 */
final class Trabalhador
{
    public function __construct(
        private readonly Fila $fila,
        private readonly Rotinas $rotinas,
        private readonly RegistroDeTarefas $registro,
        private readonly LoggerInterface $logger,
        private readonly ClockInterface $relogio,
    ) {
    }

    /**
     * @return array{feitas:int, falhas:list<string>}
     */
    public function rodar(int $segundos = 50): array
    {
        $fim = $this->relogio->now()->modify("+{$segundos} seconds");
        $this->rotinas->chamar();

        $feitas = 0;
        $falhas = [];
        while ($this->relogio->now() < $fim && ($tarefa = $this->fila->reservar($this->registro->nomes())) !== null) {
            try {
                $this->registro->criar($tarefa->nome)->executar($tarefa->dados);
            } catch (\Throwable $e) { // uma tarefa com defeito não impede as outras
                $continua = $this->fila->falhar($tarefa, $e);
                $this->logger->error('Tarefa automática falhou.', ['tarefa' => $tarefa->nome, 'tentativa' => $tarefa->tentativa, 'exception' => $e]);
                $falhas[] = sprintf('%s: %s%s', $tarefa->nome, $e->getMessage(), $continua ? ' (vai tentar de novo)' : ' (parada: precisa de alguém)');

                continue;
            }
            $this->fila->concluir($tarefa);
            $feitas++;
        }

        return ['feitas' => $feitas, 'falhas' => $falhas];
    }
}
