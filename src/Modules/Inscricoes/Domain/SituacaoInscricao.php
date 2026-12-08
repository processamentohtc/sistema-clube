<?php

declare(strict_types=1);

namespace Clube\Modules\Inscricoes\Domain;

/**
 * Situação de uma inscrição em evento. "pendente" aguarda pagamento da taxa;
 * "confirmada" é imediata quando a taxa é gratuita;
 * "lista_espera" quando as vagas se esgotaram.
 */
enum SituacaoInscricao: string
{
    case Pendente = 'pendente';
    case Confirmada = 'confirmada';
    case Cancelada = 'cancelada';
    case ListaEspera = 'lista_espera';

    public function rotulo(): string
    {
        return match ($this) {
            self::Pendente => 'Aguardando pagamento',
            self::Confirmada => 'Confirmada',
            self::Cancelada => 'Cancelada',
            self::ListaEspera => 'Lista de espera',
        };
    }

    /**
     * Tem lugar garantido no evento? Quem espera, não.
     */
    public function ocupaVaga(): bool
    {
        return $this === self::Pendente || $this === self::Confirmada;
    }

    /**
     * Inscrição viva (não cancelada)?
     */
    public function estaAtiva(): bool
    {
        return $this !== self::Cancelada;
    }
}
