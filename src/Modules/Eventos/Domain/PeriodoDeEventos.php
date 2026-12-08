<?php

declare(strict_types=1);

namespace Clube\Modules\Eventos\Domain;

enum PeriodoDeEventos: string
{
    /** De hoje em diante, do mais próximo ao mais distante. */
    case Proximos = 'proximos';

    /** Até ontem, do mais recente ao mais antigo. */
    case Anteriores = 'anteriores';

    /** Do mais distante no futuro ao mais antigo. */
    case Todos = 'todos';
}
