<?php

declare(strict_types=1);

namespace Clube\Modules\Eventos\Presentation;

use Clube\Modules\Eventos\Domain\EventoRepository;
use Nyholm\Psr7\Factory\Psr17Factory;
use Psr\Http\Message\ResponseInterface;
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
        private readonly Psr17Factory $psr17,
    ) {
    }

    public function index(ServerRequestInterface $request): string
    {
        return $this->twig->render('eventos/publico_lista.html.twig', [
            'eventos' => $this->eventos->publicados(),
        ]);
    }

    /**
     * @param array<string,string> $vars
     */
    public function ver(ServerRequestInterface $request, array $vars): string|ResponseInterface
    {
        $evento = $this->eventos->porId((int) $vars['id']);
        // Só o que está publicado é visível publicamente (nunca rascunho/cancelado).
        if ($evento === null || !$evento->situacao()->ehPublico()) {
            return $this->naoEncontrado();
        }

        return $this->twig->render('eventos/publico_detalhe.html.twig', [
            'e' => $evento,
            'inscricoes_abertas' => $evento->inscricoesAbertas(new \DateTimeImmutable('now')),
        ]);
    }

    private function naoEncontrado(): ResponseInterface
    {
        $resposta = $this->psr17->createResponse(404)
            ->withHeader('Content-Type', 'text/html; charset=utf-8');
        $resposta->getBody()->write('Evento não encontrado ou não disponível.');

        return $resposta;
    }
}
