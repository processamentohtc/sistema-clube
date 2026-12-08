<?php

declare(strict_types=1);

namespace Clube\Kernel\Auth;

enum RespostaDaConfirmacao
{
    case Confirmada;

    /** A prova não confere. */
    case Recusada;

    /** Tentativas demais: é preciso aguardar. */
    case Bloqueada;

    /** Não há como confirmar agora (sem credencial, serviço fora do ar). */
    case Indisponivel;
}
