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
 * Caso de uso: inscrever um associado em um evento. Ele mesmo, pelo portal, ou a equipe, por
 * quem ligou ou veio à secretaria.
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

    /**
     * @param string|null $pessoa nome do associado, quando quem inscreve é a equipe
     */
    public function executar(int $eventoId, int $associadoId, ?string $pessoa = null): int
    {
        $evento = $this->eventos->porId($eventoId);
        if ($evento === null) {
            throw new \DomainException('Evento não encontrado.');
        }

        if (!$evento->inscricoesAbertas(new \DateTimeImmutable('now'))) {
            throw new \DomainException('As inscrições para este evento não estão abertas.');
        }

        if ($this->inscricoes->existeAtivaDoAssociado($eventoId, $associadoId)) {
            throw new \DomainException($pessoa === null ? 'Você já está inscrito neste evento.' : $pessoa . ' já tem inscrição neste evento.');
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

        $this->events->dispatch(new InscricaoRealizada($id, $eventoId, $evento->titulo(), $situacao->rotulo(), $pessoa));

        return $id;
    }

    private function definirSituacao(?int $vagas, int $eventoId, bool $gratuito): SituacaoInscricao
    {
        if ($vagas !== null && $this->inscricoes->contarAtivasDoEvento($eventoId) >= $vagas) {
            return SituacaoInscricao::ListaEspera;
        }

        // Taxa gratuita confirma na hora; com taxa, fica pendente até o
        // pagamento ser confirmado (módulo Pagamentos).
        return $gratuito ? SituacaoInscricao::Confirmada : SituacaoInscricao::Pendente;
    }
}
