<?php

declare(strict_types=1);

namespace Clube\Modules\Mensalidades\Domain;

/**
 * A resposta da fonte sobre várias pessoas. Quem não está em nenhuma das listas fica como estava.
 */
final readonly class RespostaDaFonte
{
    /**
     * @param array<int,SituacaoInformada> $situacoes id do associado => situação
     * @param list<string> $problemas o que não deu para entender, para alguém corrigir. Sem nome nem CPF
     */
    public function __construct(
        public array $situacoes,
        public array $problemas = [],
    ) {
    }
}
