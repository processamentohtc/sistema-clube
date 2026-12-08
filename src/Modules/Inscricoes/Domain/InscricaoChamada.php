<?php

declare(strict_types=1);

namespace Clube\Modules\Inscricoes\Domain;

use Clube\Kernel\Events\DomainEvent;
use Clube\Kernel\Events\Fato;

/**
 * Evento de domínio: surgiu uma vaga, e a equipe chamou alguém da lista de espera.
 */
final readonly class InscricaoChamada implements DomainEvent
{
    public function __construct(
        public int $inscricaoId,
        public int $eventoId,
        public string $eventoTitulo,
        public string $pessoa,
        public string $situacao,
    ) {
    }

    public function descricaoAuditoria(): string
    {
        return sprintf('%s saiu da lista de espera do evento "%s" (situação: %s).', $this->pessoa, $this->eventoTitulo, $this->situacao);
    }

    public function fato(): Fato
    {
        return Fato::sobre('Chamou da espera', 'Inscrição', $this->inscricaoId, $this->eventoTitulo, '/gestao/eventos/inscricao/' . $this->inscricaoId)
            ->mudando(['Situação' => SituacaoInscricao::ListaEspera->rotulo()], ['Situação' => $this->situacao]);
    }
}
