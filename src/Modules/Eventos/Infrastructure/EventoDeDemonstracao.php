<?php

declare(strict_types=1);

namespace Clube\Modules\Eventos\Infrastructure;

use Clube\Kernel\Module\DadosDeDemonstracao;
use Clube\Modules\Eventos\Domain\Evento;
use Clube\Modules\Eventos\Domain\EventoRepository;
use Clube\Modules\Eventos\Domain\SituacaoEvento;
use Clube\Shared\Dinheiro;

final class EventoDeDemonstracao implements DadosDeDemonstracao
{
    private const string TITULO = 'Torneio de Verão';

    public function __construct(private readonly EventoRepository $eventos)
    {
    }

    public function ordem(): int
    {
        return 50;
    }

    public function criar(): string
    {
        foreach ($this->eventos->todos() as $evento) {
            if ($evento->titulo() === self::TITULO) {
                return 'Evento de demonstração já existente.';
            }
        }

        $this->eventos->salvar(new Evento(
            id: null,
            titulo: self::TITULO,
            inicioEm: new \DateTimeImmutable('+30 days 09:00'),
            taxaAssociado: new Dinheiro(5000),
            taxaConvidado: new Dinheiro(8000),
            descricao: 'Abertura da temporada com jogos por categoria, confraternização e premiação.',
            local: 'Quadras centrais do clube',
            inscricoesAte: new \DateTimeImmutable('+25 days 23:59'),
            vagas: 32,
            situacao: SituacaoEvento::Publicado,
        ));

        return 'Evento de demonstração garantido (Torneio de Verão, publicado).';
    }
}
