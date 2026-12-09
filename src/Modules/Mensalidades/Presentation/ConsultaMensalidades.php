<?php

declare(strict_types=1);

namespace Clube\Modules\Mensalidades\Presentation;

use Clube\Kernel\Support\Destaque;
use Clube\Modules\Mensalidades\Domain\MensalidadesRepository;
use Clube\Modules\Mensalidades\Domain\SituacaoConferida;
use Clube\Modules\Mensalidades\Domain\SituacaoDasMensalidades;
use Psr\Clock\ClockInterface;

/**
 * O que as telas mostram sobre mensalidades. Lê só a nossa cópia: nenhuma tela espera o outro
 * sistema responder. As de outros módulos chegam aqui por servico('mensalidades').
 */
final class ConsultaMensalidades
{
    public function __construct(
        private readonly MensalidadesRepository $mensalidades,
        private readonly ClockInterface $relogio,
    ) {
    }

    public function de(int $associadoId): ?SituacaoConferida
    {
        return $this->mensalidades->de($associadoId);
    }

    public function desatualizada(SituacaoConferida $situacao): bool
    {
        return $situacao->desatualizada($this->relogio->now());
    }

    /**
     * @return array<string,?string>|null para a cópia de dados do associado
     */
    public function paraCopia(int $associadoId): ?array
    {
        $atual = $this->de($associadoId);

        return $atual === null ? null : [
            'situacao' => $atual->situacao->rotulo(),
            'em_aberto_desde' => $atual->emAbertoDesde?->format('Y-m-d'),
            'informada_pelo_sistema_financeiro_em' => $atual->conferidaEm->format(DATE_ATOM),
        ];
    }

    /**
     * O cartão no início do portal. Sem informação, não há o que dizer.
     *
     * @return list<Destaque>
     */
    public function destaques(int $associadoId): array
    {
        $atual = $this->de($associadoId);

        return match ($atual?->situacao) {
            SituacaoDasMensalidades::EmDia => [new Destaque('Mensalidades', 'Tudo certo com as suas mensalidades', '/portal/mensalidades', 90, 'Em dia', 'certo')],
            SituacaoDasMensalidades::EmAtraso => [new Destaque('Mensalidades', 'Consta mensalidade em aberto', '/portal/mensalidades', 20, 'Em aberto', 'atencao')],
            default => [],
        };
    }
}
