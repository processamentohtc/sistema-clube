<?php

declare(strict_types=1);

namespace Clube\Modules\Reservas\Infrastructure;

use Clube\Kernel\Module\DadosDeDemonstracao;
use Clube\Modules\Associados\Domain\AssociadoRepository;
use Clube\Modules\Quadras\Domain\QuadraRepository;
use Clube\Modules\Reservas\Application\HoraDoClube;
use Clube\Modules\Reservas\Domain\HorarioOcupado;
use Clube\Modules\Reservas\Domain\Reserva;
use Clube\Modules\Reservas\Domain\ReservaRepository;
use Psr\Clock\ClockInterface;

/**
 * Para amanhã: uma reserva do associado de demonstração na primeira quadra e uma aula na segunda.
 */
final class ReservaDeDemonstracao implements DadosDeDemonstracao
{
    /** O do associado de demonstração (módulo Associados). */
    private const string CPF_DO_ASSOCIADO = '52998224725';

    public function __construct(
        private readonly ReservaRepository $reservas,
        private readonly QuadraRepository $quadras,
        private readonly AssociadoRepository $associados,
        private readonly ClockInterface $relogio,
    ) {
    }

    public function ordem(): int
    {
        return 70; // depois das quadras e dos associados
    }

    public function criar(): string
    {
        $quadras = $this->quadras->todas();
        $associado = null;
        foreach ($this->associados->todos() as $candidato) {
            if ($candidato->cpf()->valor() === self::CPF_DO_ASSOCIADO) {
                $associado = $candidato;
            }
        }
        if (count($quadras) < 2 || $associado === null || count($quadras[0]->horarios()) < 3) {
            return 'Reservas: sem as quadras ou o associado de demonstração; nada criado.';
        }

        $amanha = HoraDoClube::hoje($this->relogio)->modify('+1 day');
        $jogo = $quadras[0]->horarios()[2]->em($amanha);
        $aula = $quadras[1]->horarios()[0]->em($amanha);
        try {
            $this->reservas->reservar(new Reserva(null, (int) $quadras[0]->id(), $jogo, $jogo->modify(sprintf('+%d minutes', $quadras[0]->duracao())), $associado->id()));
            $this->reservas->reservar(Reserva::bloqueio((int) $quadras[1]->id(), $aula, $aula->modify('+2 hours'), 'Aula de tênis'));
        } catch (HorarioOcupado) {
            return 'Reservas: as de demonstração já existiam.';
        }

        return 'Reservas: uma reserva e uma aula para amanhã.';
    }
}
