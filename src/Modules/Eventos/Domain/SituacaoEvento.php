<?php

declare(strict_types=1);

namespace Clube\Modules\Eventos\Domain;

/**
 * Ciclo de vida de um evento. Só o que está "publicado" aparece nas páginas
 * públicas de divulgação (doc 10 §0) e aceita inscrição.
 */
enum SituacaoEvento: string
{
    case Rascunho = 'rascunho';
    case Publicado = 'publicado';
    case Encerrado = 'encerrado';
    case Cancelado = 'cancelado';

    public function rotulo(): string
    {
        return match ($this) {
            self::Rascunho => 'Rascunho',
            self::Publicado => 'Publicado',
            self::Encerrado => 'Encerrado',
            self::Cancelado => 'Cancelado',
        };
    }

    /**
     * Pode ser mostrado ao público (divulgação)?
     */
    public function ehPublico(): bool
    {
        return $this === self::Publicado;
    }
}
