<?php

declare(strict_types=1);

namespace Clube\Modules\Inscricoes\Application;

use Clube\Kernel\Events\EventDispatcher;
use Clube\Modules\Eventos\Domain\EventoRepository;
use Clube\Modules\Inscricoes\Domain\InscricaoCancelada;
use Clube\Modules\Inscricoes\Domain\InscricaoRepository;
use Clube\Modules\Inscricoes\Domain\SituacaoInscricao;
use Clube\Shared\Justificativa;

/**
 * Caso de uso: a equipe cancela a inscrição de alguém, com o motivo. O associado cancela a
 * própria por CancelarInscricao.
 */
final class CancelarPelaEquipe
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
        if ($inscricao->situacao() === SituacaoInscricao::Cancelada) {
            throw new \DomainException('Esta inscrição já está cancelada.');
        }

        $this->inscricoes->cancelar($id);
        $this->events->dispatch(new InscricaoCancelada(
            $id,
            $inscricao->eventoId(),
            $this->eventos->porId($inscricao->eventoId())?->titulo() ?? 'evento removido',
            $this->pessoas->de($inscricao)->nome,
            $motivo->valor,
        ));
    }
}
