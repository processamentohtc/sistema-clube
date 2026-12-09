<?php

declare(strict_types=1);

namespace Clube\Modules\Mensalidades\Application;

use Clube\Kernel\Tarefas\NaoAdiantaRepetir;
use Clube\Kernel\Tarefas\Tarefa;

/**
 * A rotina que mantém as cópias em dia. Com a fonte fora do ar, a fila tenta de novo sozinha.
 */
final class AtualizarMensalidades implements Tarefa
{
    public const string NOME = 'mensalidades.atualizar';

    private const int PROBLEMAS_MOSTRADOS = 5;

    public function __construct(private readonly ConferirMensalidades $conferir)
    {
    }

    public function titulo(): string
    {
        return 'Atualizar a situação das mensalidades';
    }

    public function executar(array $dados): void
    {
        $problemas = $this->conferir->deTodos();
        if ($problemas !== []) {
            throw new NaoAdiantaRepetir(sprintf(
                'Quase tudo foi atualizado, menos %s. Corrija no sistema de mensalidades ou no cadastro: %s%s',
                count($problemas) === 1 ? 'um caso' : count($problemas) . ' casos',
                implode(' ', array_slice($problemas, 0, self::PROBLEMAS_MOSTRADOS)),
                count($problemas) > self::PROBLEMAS_MOSTRADOS ? ' E outros.' : '',
            ));
        }
    }
}
