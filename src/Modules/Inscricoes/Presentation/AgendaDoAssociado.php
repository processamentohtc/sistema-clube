<?php

declare(strict_types=1);

namespace Clube\Modules\Inscricoes\Presentation;

use Clube\Kernel\Support\DataPorExtenso;
use Clube\Kernel\Support\Destaque;
use Clube\Modules\Eventos\Domain\Evento;
use Clube\Modules\Eventos\Domain\EventoRepository;
use Clube\Modules\Inscricoes\Domain\Inscricao;
use Clube\Modules\Inscricoes\Domain\InscricaoRepository;
use Clube\Modules\Inscricoes\Domain\SituacaoInscricao;
use Psr\Clock\ClockInterface;

/**
 * Eventos e inscrições do ponto de vista de um associado, para as telas do portal.
 */
final class AgendaDoAssociado
{
    private const int EVENTOS_NO_INICIO = 3;

    public function __construct(
        private readonly EventoRepository $eventos,
        private readonly InscricaoRepository $inscricoes,
        private readonly DataPorExtenso $datas,
        private readonly ClockInterface $relogio,
    ) {
    }

    /**
     * @return list<array{evento:Evento, aberto:bool, restantes:?int, inscricao:?Inscricao}>
     */
    public function proximosEventos(int $associadoId): array
    {
        $agora = $this->relogio->now();
        $itens = [];
        foreach ($this->eventos->publicados() as $evento) {
            if (!$evento->jaPassou($agora)) {
                $itens[] = $this->item($evento, $associadoId);
            }
        }

        return $itens;
    }

    /**
     * @return array{evento:Evento, aberto:bool, restantes:?int, inscricao:?Inscricao} restantes nulo = sem limite
     */
    public function item(Evento $evento, int $associadoId): array
    {
        $vagas = $evento->vagas();
        $minha = null;
        foreach ($this->inscricoes->doAssociado($associadoId) as $inscricao) {
            if ($inscricao->eventoId() === $evento->id() && $inscricao->situacao()->estaAtiva()) {
                $minha = $inscricao;
            }
        }

        return [
            'evento' => $evento,
            'aberto' => $evento->inscricoesAbertas($this->relogio->now()),
            'restantes' => $vagas === null ? null : max(0, $vagas - $this->inscricoes->contarAtivasDoEvento((int) $evento->id())),
            'inscricao' => $minha,
        ];
    }

    /**
     * @return array{atuais:list<array{inscricao:Inscricao, evento:?Evento}>, anteriores:list<array{inscricao:Inscricao, evento:?Evento}>}
     */
    public function inscricoes(int $associadoId): array
    {
        $agora = $this->relogio->now();
        $atuais = [];
        $anteriores = [];
        foreach ($this->inscricoes->doAssociado($associadoId) as $inscricao) {
            $evento = $this->eventos->porId($inscricao->eventoId());
            $linha = ['inscricao' => $inscricao, 'evento' => $evento];
            if ($inscricao->situacao()->estaAtiva() && $evento !== null && !$evento->jaPassou($agora)) {
                $atuais[] = $linha;
            } else {
                $anteriores[] = $linha;
            }
        }
        usort($atuais, static fn (array $a, array $b): int => $a['evento']?->inicioEm() <=> $b['evento']?->inicioEm());

        return ['atuais' => $atuais, 'anteriores' => $anteriores];
    }

    /**
     * A cor da situação (t.situacao).
     */
    public static function tipo(SituacaoInscricao $situacao): string
    {
        return match ($situacao) {
            SituacaoInscricao::Confirmada => 'certo',
            SituacaoInscricao::Pendente => 'atencao',
            SituacaoInscricao::ListaEspera => 'info',
            SituacaoInscricao::Cancelada => 'neutro',
        };
    }

    /**
     * Para o início do portal: primeiro o que falta pagar, depois as inscrições, depois convites a participar.
     *
     * @return list<Destaque>
     */
    public function destaques(int $associadoId): array
    {
        $destaques = [];
        foreach ($this->inscricoes($associadoId)['atuais'] as ['inscricao' => $inscricao, 'evento' => $evento]) {
            if ($evento === null) {
                continue;
            }
            $situacao = $inscricao->situacao();
            $destaques[] = new Destaque(
                titulo: $evento->titulo(),
                texto: $this->datas->quando($evento->inicioEm()),
                endereco: '/portal/inscricoes/' . $inscricao->id(),
                ordem: $situacao === SituacaoInscricao::Pendente ? 10 : 60,
                situacao: $situacao->rotulo(),
                tipo: self::tipo($situacao),
            );
        }

        $livres = array_filter(
            $this->proximosEventos($associadoId),
            static fn (array $item): bool => $item['aberto'] && $item['inscricao'] === null,
        );
        foreach (array_slice($livres, 0, self::EVENTOS_NO_INICIO) as $item) {
            $destaques[] = new Destaque(
                titulo: $item['evento']->titulo(),
                texto: $this->datas->quando($item['evento']->inicioEm()),
                endereco: '/portal/eventos/' . $item['evento']->id(),
                ordem: 80,
                situacao: 'Inscrições abertas',
            );
        }

        return $destaques;
    }
}
