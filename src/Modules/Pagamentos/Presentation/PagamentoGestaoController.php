<?php

declare(strict_types=1);

namespace Clube\Modules\Pagamentos\Presentation;

use Clube\Modules\Associados\Domain\AssociadoRepository;
use Clube\Modules\Eventos\Domain\Dinheiro;
use Clube\Modules\Eventos\Domain\EventoRepository;
use Clube\Modules\Eventos\Domain\SituacaoEvento;
use Clube\Modules\Inscricoes\Domain\InscricaoRepository;
use Clube\Modules\Inscricoes\Domain\SituacaoInscricao;
use Clube\Modules\Pagamentos\Domain\PagamentoRepository;
use Clube\Modules\Pagamentos\Domain\SituacaoPagamento;
use Nyholm\Psr7\Factory\Psr17Factory;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Twig\Environment;

/**
 * Visão interna dos pagamentos de um evento (permissão 'pagamentos.ver').
 * Destaca o dinheiro recebido que não sustenta uma inscrição — a devolução é
 * decisão de pessoas e acontece no provedor, não aqui.
 */
final class PagamentoGestaoController
{
    public function __construct(
        private readonly PagamentoRepository $pagamentos,
        private readonly EventoRepository $eventos,
        private readonly InscricaoRepository $inscricoes,
        private readonly AssociadoRepository $associados,
        private readonly Environment $twig,
        private readonly Psr17Factory $psr17,
    ) {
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

        $eventoCancelado = $evento->situacao() === SituacaoEvento::Cancelado;
        $linhas = [];
        $recebido = 0;
        /** @var array<int,true> $jaPagas inscrições que já têm um pagamento anterior */
        $jaPagas = [];

        foreach ($this->pagamentos->doEvento((int) $vars['id']) as $pagamento) {
            $inscricao = $this->inscricoes->porId($pagamento->inscricaoId);
            $associadoId = $inscricao?->associadoId();
            $nome = $associadoId !== null
                ? $this->associados->porId($associadoId)?->nome()
                : $inscricao?->nomeConvidado();

            $avaliarDevolucao = false;
            if ($pagamento->situacao === SituacaoPagamento::Pago) {
                $recebido += $pagamento->valor->centavos();
                $avaliarDevolucao = $eventoCancelado
                    || isset($jaPagas[$pagamento->inscricaoId])
                    || $inscricao?->situacao() !== SituacaoInscricao::Confirmada;
                $jaPagas[$pagamento->inscricaoId] = true;
            }

            $linhas[] = [
                'pagamento' => $pagamento,
                'nome' => $nome ?? 'Cadastro removido',
                'avaliar_devolucao' => $avaliarDevolucao,
            ];
        }

        return $this->twig->render('pagamentos/gestao_lista.html.twig', [
            'evento' => $evento,
            'linhas' => $linhas,
            'recebido' => $recebido > 0 ? (new Dinheiro($recebido))->formatado() : 'R$ 0,00',
        ]);
    }
}
