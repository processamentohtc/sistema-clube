<?php

declare(strict_types=1);

namespace Clube\Modules\Tarefas\Presentation;

use Clube\Kernel\Support\AvisoInterno;
use Clube\Kernel\Support\DataPorExtenso;
use Clube\Kernel\Support\Navegacao;
use Clube\Kernel\Tarefas\Fila;
use Clube\Kernel\Tarefas\Rotinas;
use Psr\Clock\ClockInterface;

/**
 * O recado no topo das telas, só para quem pode resolver.
 */
final class AvisoDeTarefas
{
    private const int MINUTOS_SEM_SINAL = 60;

    public function __construct(
        private readonly Fila $fila,
        private readonly Rotinas $rotinas,
        private readonly Navegacao $navegacao,
        private readonly DataPorExtenso $datas,
        private readonly ClockInterface $relogio,
    ) {
    }

    /**
     * @return list<AvisoInterno>
     */
    public function avisos(): array
    {
        if (!$this->navegacao->pode('tarefas.resolver')) {
            return [];
        }

        $avisos = [];
        $paradas = $this->fila->contarParadas();
        if ($paradas > 0) {
            $avisos[] = new AvisoInterno(
                $paradas === 1 ? 'Uma tarefa automática parou e precisa de você.' : $paradas . ' tarefas automáticas pararam e precisam de você.',
                '/gestao/tarefas',
                'Ver o que houve',
            );
        }
        $ultima = $this->rotinas->ultimaRodada();
        if ($ultima !== null && $ultima < $this->relogio->now()->modify('-' . self::MINUTOS_SEM_SINAL . ' minutes')) {
            $avisos[] = new AvisoInterno(
                'O servidor não roda as tarefas automáticas desde ' . $this->datas->quando($ultima) . '. Avise o responsável técnico.',
                '/gestao/tarefas',
                'Ver as tarefas',
            );
        }

        return $avisos;
    }
}
