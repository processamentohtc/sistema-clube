<?php

declare(strict_types=1);

namespace Clube\Modules\Inscricoes\Application;

use Clube\Kernel\Events\EventDispatcher;
use Clube\Modules\Eventos\Domain\EventoRepository;
use Clube\Modules\Inscricoes\Domain\InscricaoCancelada;
use Clube\Modules\Inscricoes\Domain\InscricaoRepository;
use Clube\Modules\Inscricoes\Domain\SituacaoInscricao;
use Psr\Clock\ClockInterface;

/**
 * Caso de uso: o associado cancela a PRÓPRIA inscrição.
 *
 * Escopo por dono: recusa cancelar inscrição de outro associado — a posse é
 * verificada no domínio, não apenas na URL.
 */
final class CancelarInscricao
{
    public function __construct(
        private readonly InscricaoRepository $inscricoes,
        private readonly EventoRepository $eventos,
        private readonly EventDispatcher $events,
        private readonly ClockInterface $relogio,
    ) {
    }

    public function executar(int $inscricaoId, int $associadoId): void
    {
        $inscricao = $this->inscricoes->porId($inscricaoId);
        if ($inscricao === null) {
            throw new \DomainException('Inscrição não encontrada.');
        }

        if (!$inscricao->pertenceA($associadoId)) {
            throw new \DomainException('Esta inscrição não pertence a você.');
        }

        if ($inscricao->situacao() === SituacaoInscricao::Cancelada) {
            throw new \DomainException('Esta inscrição já está cancelada.');
        }

        $evento = $this->eventos->porId($inscricao->eventoId());
        if ($evento !== null && $evento->jaPassou($this->relogio->now())) {
            throw new \DomainException('Este evento já aconteceu. Se precisar, fale com a secretaria.');
        }

        $this->inscricoes->cancelar($inscricaoId);

        $titulo = $evento?->titulo() ?? 'evento removido';

        $this->events->dispatch(new InscricaoCancelada($inscricaoId, $inscricao->eventoId(), $titulo));
    }
}
