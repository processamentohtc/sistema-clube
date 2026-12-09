<?php

declare(strict_types=1);

namespace Clube\Kernel\Audit;

use Clube\Kernel\Config\Config;
use Clube\Kernel\Correio\Carta;
use Clube\Kernel\Correio\Correio;
use Clube\Kernel\Tarefas\NaoAdiantaRepetir;
use Clube\Kernel\Tarefas\Tarefa;

/**
 * Uma vez por semana, manda para fora do servidor o código que resume a trilha até ali. Quem
 * controlasse o servidor e refizesse a corrente não teria como refazer as mensagens já entregues.
 */
final class TarefaDeEnviarResumo implements Tarefa
{
    public function __construct(
        private readonly ConferenciaDaTrilha $conferencia,
        private readonly Correio $correio,
        private readonly Config $config,
    ) {
    }

    public function titulo(): string
    {
        return 'Enviar o resumo da auditoria para guardar fora do servidor';
    }

    public function executar(array $dados): void
    {
        $resultado = $this->conferencia->conferir();
        if (!$resultado->integra()) {
            throw new NaoAdiantaRepetir('A trilha não confere. ' . $resultado->problema);
        }

        $this->correio->enviar(new Carta(
            (string) $this->config->get('auditoria.enviar_para', ''),
            'Auditoria: guarde esta mensagem',
            'responsável',
            [
                'A trilha de auditoria foi conferida e está íntegra. Guarde esta mensagem: ela permite provar, no futuro, que nada foi alterado até aqui.',
                sprintf("Registro nº %d, conferido em %s\n%s", $resultado->ateNumero, $resultado->feitaEm->format('d/m/Y H:i T'), $resultado->resumo),
                'Para comparar, veja os dados técnicos do registro com esse número, na tela de auditoria: o código precisa ser o mesmo.',
            ],
        ));
    }
}
