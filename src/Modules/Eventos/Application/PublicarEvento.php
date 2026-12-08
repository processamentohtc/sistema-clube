<?php

declare(strict_types=1);

namespace Clube\Modules\Eventos\Application;

use Clube\Kernel\Events\EventDispatcher;
use Clube\Modules\Eventos\Domain\EventoAtualizado;
use Clube\Modules\Eventos\Domain\EventoRepository;
use Clube\Modules\Eventos\Domain\SituacaoEvento;
use Psr\Clock\ClockInterface;

/**
 * Caso de uso: divulgar um rascunho. Ele passa a aparecer no site e a receber inscrições.
 */
final class PublicarEvento
{
    public function __construct(
        private readonly EventoRepository $eventos,
        private readonly EventDispatcher $events,
        private readonly ClockInterface $relogio,
    ) {
    }

    public function executar(int $id): void
    {
        $evento = $this->eventos->porId($id) ?? throw new \DomainException('Evento não encontrado.');
        if ($evento->situacao() !== SituacaoEvento::Rascunho) {
            throw new \DomainException('Este evento não é mais um rascunho.');
        }
        if ($evento->jaPassou($this->relogio->now())) {
            throw new \DomainException('A data deste evento já passou. Corrija o início antes de publicar.');
        }

        $publicado = $evento->publicado();
        $this->eventos->salvar($publicado);
        $this->events->dispatch(new EventoAtualizado(
            $id,
            $evento->titulo(),
            $publicado->situacao()->rotulo(),
            $evento->paraAuditoria(),
            $publicado->paraAuditoria(),
        ));
    }
}
