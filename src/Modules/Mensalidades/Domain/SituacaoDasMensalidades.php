<?php

declare(strict_types=1);

namespace Clube\Modules\Mensalidades\Domain;

/**
 * O que o dono da informação (o sistema financeiro do clube) diz. Nunca é decidido aqui.
 */
enum SituacaoDasMensalidades: string
{
    case EmDia = 'em_dia';
    case EmAtraso = 'em_atraso';
    case NaoEncontrado = 'nao_encontrado';

    public function rotulo(): string
    {
        return match ($this) {
            self::EmDia => 'Em dia',
            self::EmAtraso => 'Em aberto',
            self::NaoEncontrado => 'Não encontrado no sistema de mensalidades',
        };
    }
}
