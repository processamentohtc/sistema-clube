<?php

declare(strict_types=1);

namespace Clube\Modules\Inscricoes\Presentation;

use Clube\Modules\Eventos\Domain\Evento;
use Clube\Modules\Inscricoes\Domain\InscricaoRepository;
use Clube\Modules\Inscricoes\Domain\SituacaoInscricao;

/**
 * O que as telas de OUTROS módulos podem perguntar sobre inscrições. Chega a elas por
 * servico('inscricoes'), nulo com o módulo desligado.
 */
final class ConsultaInscricoes
{
    public function __construct(
        private readonly InscricaoRepository $inscricoes,
        private readonly AgendaDoAssociado $agenda,
    ) {
    }

    /**
     * "12 de 32 vagas ocupadas" ou "12 inscritos".
     */
    public function vagas(Evento $evento): string
    {
        $quantas = $this->inscricoes->contarPorSituacao((int) $evento->id());
        $ocupadas = $quantas[SituacaoInscricao::Pendente->value] + $quantas[SituacaoInscricao::Confirmada->value];

        return match (true) {
            $evento->vagas() !== null => sprintf('%d de %d %s', $ocupadas, $evento->vagas(), $evento->vagas() === 1 ? 'vaga ocupada' : 'vagas ocupadas'),
            $ocupadas === 0 => 'nenhum inscrito',
            default => $ocupadas . ($ocupadas === 1 ? ' inscrito' : ' inscritos'),
        };
    }

    /**
     * As vagas e o que pede atenção: quem falta pagar e quem espera.
     */
    public function resumo(Evento $evento): string
    {
        $quantas = $this->inscricoes->contarPorSituacao((int) $evento->id());
        $pendentes = $quantas[SituacaoInscricao::Pendente->value];
        $espera = $quantas[SituacaoInscricao::ListaEspera->value];

        return ucfirst(implode(' · ', array_filter([
            $this->vagas($evento),
            $pendentes > 0 ? $pendentes . ' aguardando pagamento' : '',
            $espera > 0 ? $espera . ' na lista de espera' : '',
        ])));
    }

    /**
     * Todas, para a cópia de dados do associado.
     *
     * @return list<array<string,?string>>
     */
    public function paraCopia(int $associadoId): array
    {
        ['atuais' => $atuais, 'anteriores' => $anteriores] = $this->agenda->inscricoes($associadoId);

        return array_map(static fn (array $linha): array => [
            'evento' => $linha['evento']?->titulo() ?? 'evento excluído',
            'inicio_do_evento' => $linha['evento']?->inicioEm()->format(DATE_ATOM),
            'situacao' => $linha['inscricao']->situacao()->rotulo(),
            'taxa' => $linha['inscricao']->valor()->formatado(),
            'feita_em' => $linha['inscricao']->criadoEm()?->format(DATE_ATOM),
            'cancelada_em' => $linha['inscricao']->canceladoEm()?->format(DATE_ATOM),
        ], [...$atuais, ...$anteriores]);
    }

    /**
     * Inscrições do associado em eventos que ainda vão acontecer.
     *
     * @return list<array{endereco:string, titulo:string, quando:\DateTimeImmutable, situacao:string, tipo:string}>
     */
    public function doAssociado(int $associadoId): array
    {
        $itens = [];
        foreach ($this->agenda->inscricoes($associadoId)['atuais'] as ['inscricao' => $inscricao, 'evento' => $evento]) {
            if ($evento !== null) {
                $itens[] = [
                    'endereco' => '/gestao/eventos/inscricao/' . $inscricao->id(),
                    'titulo' => $evento->titulo(),
                    'quando' => $evento->inicioEm(),
                    'situacao' => $inscricao->situacao()->rotulo(),
                    'tipo' => AgendaDoAssociado::tipo($inscricao->situacao()),
                ];
            }
        }

        return $itens;
    }
}
