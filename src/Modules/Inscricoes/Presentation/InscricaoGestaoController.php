<?php

declare(strict_types=1);

namespace Clube\Modules\Inscricoes\Presentation;

use Clube\Modules\Associados\Domain\AssociadoRepository;
use Clube\Modules\Eventos\Domain\EventoRepository;
use Clube\Modules\Inscricoes\Application\GerarTokenConvite;
use Clube\Modules\Inscricoes\Domain\InscricaoRepository;
use Nyholm\Psr7\Factory\Psr17Factory;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Twig\Environment;

/**
 * Visão interna (gestão) dos inscritos em um evento. Área operacional, exige a
 * permissão 'inscricoes.ver'.
 */
final class InscricaoGestaoController
{
    public function __construct(
        private readonly Environment $twig,
        private readonly EventoRepository $eventos,
        private readonly InscricaoRepository $inscricoes,
        private readonly AssociadoRepository $associados,
        private readonly GerarTokenConvite $gerarToken,
        private readonly Psr17Factory $psr17,
    ) {
    }

    /**
     * Gera (ou regenera) o link público de convite do evento.
     *
     * @param array<string,string> $vars
     */
    public function gerarConvite(ServerRequestInterface $request, array $vars): ResponseInterface
    {
        $id = (int) $vars['id'];
        try {
            $this->gerarToken->executar($id);
        } catch (\DomainException) {
            return $this->psr17->createResponse(404)->withHeader('Location', '/gestao/eventos');
        }

        return $this->psr17->createResponse(302)->withHeader('Location', '/gestao/eventos/' . $id);
    }

    /**
     * @param array<string,string> $vars
     */
    public function doEvento(ServerRequestInterface $request, array $vars): string|ResponseInterface
    {
        $evento = $this->eventos->porId((int) $vars['id']);
        if ($evento === null) {
            $resposta = $this->psr17->createResponse(404)
                ->withHeader('Content-Type', 'text/html; charset=utf-8');
            $resposta->getBody()->write('Evento não encontrado.');

            return $resposta;
        }

        $linhas = [];
        foreach ($this->inscricoes->doEvento((int) $vars['id']) as $inscricao) {
            $associadoId = $inscricao->associadoId();
            if ($associadoId !== null) {
                $nome = $this->associados->porId($associadoId)?->nome() ?? 'Associado removido';
                $tipo = 'Associado';
            } else {
                $nome = $inscricao->nomeConvidado() ?? 'Convidado';
                $tipo = 'Convidado';
            }
            $linhas[] = [
                'inscricao' => $inscricao,
                'nome' => $nome,
                'tipo' => $tipo,
            ];
        }

        return $this->twig->render('inscricoes/gestao_lista.html.twig', [
            'evento' => $evento,
            'linhas' => $linhas,
        ]);
    }
}
