<?php

declare(strict_types=1);

namespace Clube\Modules\Inscricoes\Application;

use Clube\Kernel\Events\EventDispatcher;
use Clube\Modules\Eventos\Domain\EventoRepository;
use Clube\Modules\Eventos\Domain\SituacaoEvento;
use Clube\Modules\Inscricoes\Domain\InscricaoChamada;
use Clube\Modules\Inscricoes\Domain\InscricaoRepository;
use Clube\Modules\Inscricoes\Domain\SituacaoInscricao;
use Psr\Clock\ClockInterface;

/**
 * Caso de uso: dar a vaga que surgiu a alguém da lista de espera. Com taxa, a pessoa passa a
 * dever o pagamento; sem taxa, já fica confirmada.
 */
final class ChamarDaEspera
{
    public function __construct(
        private readonly InscricaoRepository $inscricoes,
        private readonly EventoRepository $eventos,
        private readonly PessoasInscritas $pessoas,
        private readonly EventDispatcher $events,
        private readonly ClockInterface $relogio,
    ) {
    }

    public function executar(int $id): void
    {
        $inscricao = $this->inscricoes->porId($id) ?? throw new \DomainException('Inscrição não encontrada.');
        $evento = $this->eventos->porId($inscricao->eventoId());
        if ($evento === null || $evento->situacao() === SituacaoEvento::Cancelado || $evento->jaPassou($this->relogio->now())) {
            throw new \DomainException('Este evento foi cancelado, excluído ou já aconteceu.');
        }

        $quantas = $this->inscricoes->contarPorSituacao($inscricao->eventoId());
        $ocupadas = $quantas[SituacaoInscricao::Pendente->value] + $quantas[SituacaoInscricao::Confirmada->value];
        if ($evento->vagas() !== null && $ocupadas >= $evento->vagas()) {
            throw new \DomainException('Não há vaga livre. Aumente as vagas do evento ou cancele uma inscrição antes.');
        }

        $nova = $inscricao->valor()->ehZero() ? SituacaoInscricao::Confirmada : SituacaoInscricao::Pendente;
        if (!$this->inscricoes->tirarDaEspera($id, $nova)) {
            throw new \DomainException('Esta inscrição não está na lista de espera.');
        }

        $this->events->dispatch(new InscricaoChamada(
            $id,
            $inscricao->eventoId(),
            $evento->titulo(),
            $this->pessoas->de($inscricao)->nome,
            $nova->rotulo(),
        ));
    }
}
