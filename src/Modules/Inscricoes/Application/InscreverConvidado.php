<?php

declare(strict_types=1);

namespace Clube\Modules\Inscricoes\Application;

use Clube\Kernel\Events\EventDispatcher;
use Clube\Modules\Eventos\Domain\EventoRepository;
use Clube\Modules\Inscricoes\Domain\DadosConvidado;
use Clube\Modules\Inscricoes\Domain\Inscricao;
use Clube\Modules\Inscricoes\Domain\InscricaoRealizada;
use Clube\Modules\Inscricoes\Domain\InscricaoRepository;
use Clube\Modules\Inscricoes\Domain\SituacaoInscricao;

/**
 * Caso de uso: inscrever um CONVIDADO (sem conta) via link público por token.
 *
 * Regras: evento com inscrições abertas; consentimento LGPD obrigatório (dado
 * pessoal de convidado); esgotadas as vagas, lista de espera. O valor é a taxa
 * de convidado, congelada no ato.
 */
final class InscreverConvidado
{
    public function __construct(
        private readonly InscricaoRepository $inscricoes,
        private readonly EventoRepository $eventos,
        private readonly EventDispatcher $events,
    ) {
    }

    public function executar(int $eventoId, DadosConvidado $convidado, bool $consentimentoLgpd): int
    {
        $evento = $this->eventos->porId($eventoId);
        if ($evento === null) {
            throw new \DomainException('Evento não encontrado.');
        }

        if (!$evento->inscricoesAbertas(new \DateTimeImmutable('now'))) {
            throw new \DomainException('As inscrições para este evento não estão abertas.');
        }

        if (!$consentimentoLgpd) {
            throw new \DomainException('É necessário aceitar a Política de Privacidade para concluir a inscrição.');
        }

        $valor = $evento->taxaConvidado();

        $situacao = SituacaoInscricao::Pendente;
        if ($evento->vagas() !== null && $this->inscricoes->contarAtivasDoEvento($eventoId) >= $evento->vagas()) {
            $situacao = SituacaoInscricao::ListaEspera;
        } elseif ($valor->ehZero()) {
            $situacao = SituacaoInscricao::Confirmada;
        }

        $inscricao = new Inscricao(
            id: null,
            eventoId: $eventoId,
            associadoId: null,
            valor: $valor,
            situacao: $situacao,
            convidado: $convidado,
            consentimentoEm: (new \DateTimeImmutable('now'))->format(DATE_ATOM),
            codigo: 'ins_' . bin2hex(random_bytes(16)),
        );

        $id = $this->inscricoes->salvar($inscricao);

        $this->events->dispatch(new InscricaoRealizada($id, $eventoId, $evento->titulo(), $situacao->rotulo()));

        return $id;
    }
}
