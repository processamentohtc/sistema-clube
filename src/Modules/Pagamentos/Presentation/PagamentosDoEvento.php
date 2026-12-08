<?php

declare(strict_types=1);

namespace Clube\Modules\Pagamentos\Presentation;

use Clube\Modules\Associados\Domain\AssociadoRepository;
use Clube\Modules\Eventos\Domain\Evento;
use Clube\Modules\Eventos\Domain\SituacaoEvento;
use Clube\Modules\Inscricoes\Domain\Inscricao;
use Clube\Modules\Inscricoes\Domain\InscricaoRepository;
use Clube\Modules\Inscricoes\Domain\SituacaoInscricao;
use Clube\Modules\Pagamentos\Domain\Pagamento;
use Clube\Modules\Pagamentos\Domain\PagamentoRepository;
use Clube\Modules\Pagamentos\Domain\SituacaoPagamento;
use Clube\Shared\Dinheiro;

/**
 * Os pagamentos de um evento como a equipe precisa ver: quem, quanto e, principalmente, o
 * dinheiro recebido que não sustenta uma inscrição. A devolução é decisão de pessoas e
 * acontece no provedor, não aqui.
 */
final class PagamentosDoEvento
{
    public function __construct(
        private readonly PagamentoRepository $pagamentos,
        private readonly InscricaoRepository $inscricoes,
        private readonly AssociadoRepository $associados,
    ) {
    }

    /**
     * @return list<array{pagamento:Pagamento, nome:string, a_devolver:bool}> o que pede devolução primeiro; depois, do mais recente ao mais antigo
     */
    public function linhas(Evento $evento): array
    {
        $inscricoes = $this->inscricoes((int) $evento->id());
        $associados = $this->associados->porIds(array_values(array_filter(
            array_map(static fn (Inscricao $i): ?int => $i->associadoId(), $inscricoes),
            static fn (?int $id): bool => $id !== null,
        )));

        $linhas = [];
        /** @var array<int,true> $jaPagas inscrições que já têm um pagamento anterior */
        $jaPagas = [];
        foreach ($this->pagamentos->doEvento((int) $evento->id()) as $pagamento) {
            $inscricao = $inscricoes[$pagamento->inscricaoId] ?? null;
            $associadoId = $inscricao?->associadoId();
            $nome = $associadoId !== null ? ($associados[$associadoId] ?? null)?->nome() : $inscricao?->nomeConvidado();

            $aDevolver = false;
            if ($pagamento->situacao === SituacaoPagamento::Pago) {
                $aDevolver = $evento->situacao() === SituacaoEvento::Cancelado
                    || isset($jaPagas[$pagamento->inscricaoId])
                    || $inscricao?->situacao() !== SituacaoInscricao::Confirmada
                    || $inscricao->confirmadaPelaEquipeEm() !== null; // acertou na secretaria e pagou de novo no site
                $jaPagas[$pagamento->inscricaoId] = true;
            }
            $linhas[] = ['pagamento' => $pagamento, 'nome' => $nome ?? 'Cadastro excluído', 'a_devolver' => $aDevolver];
        }

        $linhas = array_reverse($linhas);
        usort($linhas, static fn (array $a, array $b): int => $b['a_devolver'] <=> $a['a_devolver']);

        return $linhas;
    }

    /**
     * @return array{recebido:string, pela_equipe:?string, a_devolver:int, texto:string}
     */
    public function resumo(Evento $evento): array
    {
        $recebido = 0;
        $aDevolver = 0;
        foreach ($this->linhas($evento) as $linha) {
            $recebido += $linha['pagamento']->situacao === SituacaoPagamento::Pago ? $linha['pagamento']->valor->centavos() : 0;
            $aDevolver += $linha['a_devolver'] ? 1 : 0;
        }

        $confirmadas = array_filter(
            $this->inscricoes((int) $evento->id()),
            static fn (Inscricao $i): bool => $i->confirmadaPelaEquipeEm() !== null && $i->situacao() === SituacaoInscricao::Confirmada,
        );
        $valor = array_sum(array_map(static fn (Inscricao $i): int => $i->valor()->centavos(), $confirmadas));
        $peloSite = $this->reais($recebido);

        return [
            'recebido' => $peloSite,
            'pela_equipe' => $confirmadas === [] ? null : sprintf('%d, somando %s', count($confirmadas), $this->reais($valor)),
            'a_devolver' => $aDevolver,
            'texto' => $peloSite . ' recebidos pelo site',
        ];
    }

    /**
     * @return array<int,Inscricao>
     */
    private function inscricoes(int $eventoId): array
    {
        $porId = [];
        foreach ($this->inscricoes->doEvento($eventoId) as $inscricao) {
            $porId[(int) $inscricao->id()] = $inscricao;
        }

        return $porId;
    }

    private function reais(int $centavos): string
    {
        return $centavos === 0 ? 'R$ 0,00' : (new Dinheiro($centavos))->formatado(); // "Gratuito" não faria sentido aqui
    }
}
