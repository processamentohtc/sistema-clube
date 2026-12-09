<?php

declare(strict_types=1);

namespace Clube\Kernel\Tarefas;

/**
 * Um trabalho feito fora da tela: falar com outro sistema, enviar uma mensagem, conferir algo.
 *
 * Pode rodar mais de uma vez para o mesmo pedido (o servidor pode cair no fim, antes de anotar
 * que terminou). Escreva-o de modo que repetir não duplique nada.
 */
interface Tarefa
{
    /**
     * Como a equipe lê: "Atualizar a situação das mensalidades".
     */
    public function titulo(): string;

    /**
     * Terminar sem exceção é ter dado certo. Uma exceção qualquer faz tentar de novo, cada vez
     * mais tarde; {@see NaoAdiantaRepetir} chama uma pessoa na hora.
     *
     * @param array<string,mixed> $dados os que foram dados à Fila
     */
    public function executar(array $dados): void;
}
