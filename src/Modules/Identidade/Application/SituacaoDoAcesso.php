<?php

declare(strict_types=1);

namespace Clube\Modules\Identidade\Application;

enum SituacaoDoAcesso
{
    /** A sessão está aberta. */
    case Entrou;

    /** A prova não confere. */
    case Recusado;

    /** Tentativas demais: é preciso aguardar. */
    case Bloqueado;

    /** Falta uma etapa: ver Acesso::etapa(). */
    case Continua;

    /** A entrada em etapas demorou demais ou foi abandonada: recomeçar. */
    case Expirou;

    /** A função da pessoa exige um segundo fator, e ela não tem nenhum cadastrado. */
    case SemSegundoFator;
}
