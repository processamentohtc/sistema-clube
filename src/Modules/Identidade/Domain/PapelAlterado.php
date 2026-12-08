<?php

declare(strict_types=1);

namespace Clube\Modules\Identidade\Domain;

use Clube\Kernel\Events\DomainEvent;

/**
 * Fato: um papel foi criado ou mudou. Diz o que cada pessoa que o tem passou a poder ou não.
 */
final readonly class PapelAlterado implements DomainEvent
{
    /**
     * @param list<string> $concedidas
     * @param list<string> $retiradas
     */
    public function __construct(
        public string $papel,
        public bool $novo,
        public array $concedidas,
        public array $retiradas,
    ) {
    }

    public function descricaoAuditoria(): string
    {
        return sprintf(
            'Papel "%s" foi %s.%s%s',
            $this->papel,
            $this->novo ? 'criado' : 'alterado',
            $this->concedidas === [] ? '' : ' Permissões concedidas: ' . implode(', ', $this->concedidas) . '.',
            $this->retiradas === [] ? '' : ' Permissões retiradas: ' . implode(', ', $this->retiradas) . '.',
        );
    }
}
