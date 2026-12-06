<?php

declare(strict_types=1);

namespace Clube\Modules\Inscricoes\Domain;

/**
 * Situação de uma inscrição em evento. "pendente" aguarda pagamento da taxa
 * (próximo incremento); "confirmada" é imediata quando a taxa é gratuita;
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
            self::Pendente => 'Pendente',
            self::Confirmada => 'Confirmada',
            self::Cancelada => 'Cancelada',
            self::ListaEspera => 'Lista de espera',
        };
    }

    /**
     * Ocupa vaga / conta como inscrição viva (não cancelada)?
     */
    public function estaAtiva(): bool
    {
        return $this !== self::Cancelada;
    }
}
