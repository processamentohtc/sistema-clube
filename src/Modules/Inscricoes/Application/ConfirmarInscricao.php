<?php

declare(strict_types=1);

namespace Clube\Modules\Inscricoes\Application;

use Clube\Kernel\Events\EventDispatcher;
use Clube\Modules\Eventos\Domain\EventoRepository;
use Clube\Modules\Eventos\Domain\SituacaoEvento;
use Clube\Modules\Inscricoes\Domain\InscricaoConfirmada;
use Clube\Modules\Inscricoes\Domain\InscricaoRepository;
use Clube\Shared\Justificativa;

/**
 * Caso de uso: a equipe confirma quem acertou a taxa fora do pagamento online (na secretaria,
 * cortesia). Exige dizer como, porque ninguém mais confere esse dinheiro.
 */
final class ConfirmarInscricao
{
    public function __construct(
        private readonly InscricaoRepository $inscricoes,
        private readonly EventoRepository $eventos,
        private readonly PessoasInscritas $pessoas,
        private readonly EventDispatcher $events,
    ) {
    }

    public function executar(int $id, string $justificativa): void
    {
        $motivo = new Justificativa($justificativa);
        $inscricao = $this->inscricoes->porId($id) ?? throw new \DomainException('Inscrição não encontrada.');
        $evento = $this->eventos->porId($inscricao->eventoId());
        if ($evento === null || $evento->situacao() === SituacaoEvento::Cancelado) {
            throw new \DomainException('Este evento foi cancelado ou excluído.');
        }
        if (!$this->inscricoes->confirmarPelaEquipe($id)) {
            throw new \DomainException('Esta inscrição não está aguardando pagamento. Confira a situação dela.');
        }

        $this->events->dispatch(new InscricaoConfirmada(
            $id,
            $inscricao->eventoId(),
            $evento->titulo(),
            $this->pessoas->de($inscricao)->nome,
            $motivo->valor,
        ));
    }
}
