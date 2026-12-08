<?php

declare(strict_types=1);

namespace Clube\Modules\Identidade\Domain;

use Clube\Kernel\Events\DomainEvent;
use Clube\Kernel\Events\Fato;

/**
 * Fato: um papel foi criado ou mudou. Diz o que cada pessoa que o tem passou a poder ou não.
 */
final readonly class PapelAlterado implements DomainEvent
{
    /**
     * @param list<string> $concedidas o que passou a poder, como a pessoa lê: "Editar setores"
     * @param list<string> $retiradas
     * @param array<string,?string> $antes
     * @param array<string,?string> $depois
     */
    public function __construct(
        public int $papelId,
        public string $papel,
        public bool $novo,
        public array $concedidas,
        public array $retiradas,
        public array $antes,
        public array $depois,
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

    public function fato(): Fato
    {
        return Fato::sobre($this->novo ? 'Criou' : 'Alterou', 'Papel', $this->papelId, $this->papel, '/gestao/papeis/' . $this->papelId)
            ->mudando($this->antes, $this->depois)
            ->sensivel();
    }
}
