<?php

declare(strict_types=1);

namespace Clube\Modules\Associados\Domain;

/**
 * Situação do associado — afeta o acesso (ver especificação, doc 12).
 * A inadimplência terá origem no sistema financeiro externo (integração).
 */
enum SituacaoAssociado: string
{
    case Ativo = 'ativo';
    case Inadimplente = 'inadimplente';
    case Suspenso = 'suspenso';

    public function rotulo(): string
    {
        return match ($this) {
            self::Ativo => 'Ativo',
            self::Inadimplente => 'Inadimplente',
            self::Suspenso => 'Suspenso',
        };
    }
}
