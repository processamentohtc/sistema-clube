<?php

declare(strict_types=1);

namespace Clube\Modules\Inscricoes\Application;

use Clube\Kernel\Events\EventDispatcher;
use Clube\Modules\Eventos\Domain\EventoRepository;
use Clube\Modules\Inscricoes\Domain\Inscricao;
use Clube\Modules\Inscricoes\Domain\InscricaoRealizada;
use Clube\Modules\Inscricoes\Domain\InscricaoRepository;
use Clube\Modules\Inscricoes\Domain\SituacaoInscricao;

/**
 * Caso de uso: inscrever o associado logado em um evento.
 *
 * Regras: o evento precisa existir e estar com inscrições abertas; não pode
 * haver inscrição ativa do mesmo associado; esgotadas as vagas, entra em lista
 * de espera. O valor é congelado (snapshot da taxa de associado no ato).
 */
final class InscreverAssociado
{
    public function __construct(
        private readonly InscricaoRepository $inscricoes,
        private readonly EventoRepository $eventos,
        private readonly EventDispatcher $events,
    ) {
    }

    public function executar(int $eventoId, int $associadoId): int
    {
        $evento = $this->eventos->porId($eventoId);
        if ($evento === null) {
            throw new \DomainException('Evento não encontrado.');
        }

        if (!$evento->inscricoesAbertas(new \DateTimeImmutable('now'))) {
            throw new \DomainException('As inscrições para este evento não estão abertas.');
        }

        if ($this->inscricoes->existeAtivaDoAssociado($eventoId, $associadoId)) {
            throw new \DomainException('Você já está inscrito neste evento.');
        }

        $valor = $evento->taxaAssociado();
        $situacao = $this->definirSituacao($evento->vagas(), $eventoId, $valor->ehZero());

        $inscricao = new Inscricao(
            id: null,
            eventoId: $eventoId,
            associadoId: $associadoId,
            valor: $valor,
            situacao: $situacao,
        );

        $id = $this->inscricoes->salvar($inscricao);

        $this->events->dispatch(new InscricaoRealizada($id, $eventoId, $evento->titulo(), $situacao->rotulo()));

        return $id;
    }

    private function definirSituacao(?int $vagas, int $eventoId, bool $gratuito): SituacaoInscricao
    {
        if ($vagas !== null && $this->inscricoes->contarAtivasDoEvento($eventoId) >= $vagas) {
            return SituacaoInscricao::ListaEspera;
        }

        // Taxa gratuita confirma na hora; com taxa, fica pendente de pagamento
        // (gateway chega no próximo incremento da Fase 2).
        return $gratuito ? SituacaoInscricao::Confirmada : SituacaoInscricao::Pendente;
    }
}
