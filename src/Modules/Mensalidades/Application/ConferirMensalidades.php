<?php

declare(strict_types=1);

namespace Clube\Modules\Mensalidades\Application;

use Clube\Kernel\Events\EventDispatcher;
use Clube\Modules\Associados\Domain\Associado;
use Clube\Modules\Associados\Domain\AssociadoRepository;
use Clube\Modules\Mensalidades\Domain\FonteDeMensalidades;
use Clube\Modules\Mensalidades\Domain\FonteForaDoAr;
use Clube\Modules\Mensalidades\Domain\MensalidadesMudaram;
use Clube\Modules\Mensalidades\Domain\MensalidadesRepository;
use Clube\Modules\Mensalidades\Domain\SituacaoConferida;
use Psr\Clock\ClockInterface;

/**
 * Caso de uso: perguntar à fonte e atualizar as nossas cópias. Repetir não faz mal.
 */
final class ConferirMensalidades
{
    private const int POR_VEZ = 200;

    /** Ao repetir depois de uma queda no meio, não pergunta outra vez por quem acabou de ser conferido. */
    private const int MINUTOS_RECENTE = 30;

    public function __construct(
        private readonly FonteDeMensalidades $fonte,
        private readonly AssociadoRepository $associados,
        private readonly MensalidadesRepository $mensalidades,
        private readonly EventDispatcher $events,
        private readonly ClockInterface $relogio,
    ) {
    }

    /**
     * @return list<string> problemas que só uma pessoa resolve
     * @throws FonteForaDoAr o que já tinha sido conferido continua valendo
     */
    public function deTodos(): array
    {
        $recentes = array_flip($this->mensalidades->conferidosDesde(
            $this->relogio->now()->modify('-' . self::MINUTOS_RECENTE . ' minutes')
        ));
        $faltam = array_filter($this->associados->todos(), static fn (Associado $a): bool => !isset($recentes[(int) $a->id()]));

        $problemas = [];
        foreach (array_chunk($faltam, self::POR_VEZ) as $grupo) {
            $problemas = [...$problemas, ...$this->conferir($grupo)];
        }

        return $problemas;
    }

    /**
     * @return list<string> problemas que só uma pessoa resolve
     * @throws FonteForaDoAr
     */
    public function de(int $associadoId): array
    {
        $associado = $this->associados->porId($associadoId) ?? throw new \DomainException('Associado não encontrado.');

        return $this->conferir([$associado]);
    }

    /**
     * @param list<Associado> $associados
     * @return list<string>
     */
    private function conferir(array $associados): array
    {
        $cpfs = [];
        $nomes = [];
        foreach ($associados as $associado) {
            $cpfs[(int) $associado->id()] = $associado->cpf();
            $nomes[(int) $associado->id()] = $associado->nome();
        }

        $perguntadoEm = $this->relogio->now(); // antes da resposta: o que mudar lá no meio fica para a próxima
        $resposta = $this->fonte->consultar($cpfs);

        foreach (array_intersect_key($resposta->situacoes, $cpfs) as $id => $informada) {
            $antes = $this->mensalidades->de($id);
            $nova = new SituacaoConferida($id, $informada->situacao, $perguntadoEm, $informada->emAbertoDesde);
            if ($this->mensalidades->guardar($nova) && $antes !== null && $antes->situacao !== $nova->situacao) {
                $this->events->dispatch(new MensalidadesMudaram($id, $nomes[$id], $antes->situacao, $nova->situacao));
            }
        }

        return $resposta->problemas;
    }
}
