<?php

declare(strict_types=1);

namespace Clube\Modules\Eventos\Presentation;

use Clube\Kernel\Http\NaoEncontrado;
use Clube\Modules\Eventos\Domain\Evento;
use Clube\Modules\Eventos\Domain\EventoRepository;
use Psr\Clock\ClockInterface;
use Psr\Http\Message\ServerRequestInterface;
use Twig\Environment;

/**
 * Páginas públicas de divulgação de eventos (sem login, só leitura, sem dado
 * pessoal — doc 10 §0/§1.1). Mostra apenas eventos publicados.
 */
final class EventoPublicoController
{
    public function __construct(
        private readonly Environment $twig,
        private readonly EventoRepository $eventos,
        private readonly ClockInterface $relogio,
    ) {
    }

    public function index(ServerRequestInterface $request): string
    {
        $agora = $this->relogio->now();

        return $this->twig->render('@Eventos/publico_lista.html.twig', [
            'eventos' => array_filter(
                $this->eventos->publicados(),
                static fn (Evento $evento): bool => !$evento->jaPassou($agora),
            ),
        ]);
    }

    /**
     * @param array<string,string> $vars
     */
    public function ver(ServerRequestInterface $request, array $vars): string
    {
        $evento = $this->eventos->porId((int) $vars['id']);
        // Só o que está publicado é visível publicamente (nunca rascunho/cancelado).
        if ($evento === null || !$evento->situacao()->ehPublico()) {
            throw new NaoEncontrado('Este evento não existe ou não está mais disponível.');
        }

        return $this->twig->render('@Eventos/publico_detalhe.html.twig', [
            'e' => $evento,
            'inscricoes_abertas' => $evento->inscricoesAbertas($this->relogio->now()),
        ]);
    }
}
