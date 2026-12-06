<?php

declare(strict_types=1);

namespace Clube\Modules\Eventos\Application;

use Clube\Kernel\Events\EventDispatcher;
use Clube\Modules\Eventos\Domain\Dinheiro;
use Clube\Modules\Eventos\Domain\Evento;
use Clube\Modules\Eventos\Domain\EventoCriado;
use Clube\Modules\Eventos\Domain\EventoRepository;

/**
 * Caso de uso: criar um evento. Valida, persiste e anuncia o fato.
 */
final class CadastrarEvento
{
    public function __construct(
        private readonly EventoRepository $eventos,
        private readonly EventDispatcher $events,
    ) {
    }

    public function executar(NovoEvento $dados): int
    {
        $evento = new Evento(
            id: null,
            titulo: $dados->titulo,
            inicioEm: EntradaEvento::dataObrigatoria($dados->inicioEm),
            taxaAssociado: Dinheiro::deTexto($dados->taxaAssociado),
            taxaConvidado: Dinheiro::deTexto($dados->taxaConvidado),
            descricao: self::ouNulo($dados->descricao),
            local: self::ouNulo($dados->local),
            inscricoesAte: EntradaEvento::dataOpcional($dados->inscricoesAte),
            vagas: $dados->vagas,
            situacao: EntradaEvento::situacao($dados->situacao),
        );

        $id = $this->eventos->salvar($evento);

        $this->events->dispatch(new EventoCriado($id, $evento->titulo()));

        return $id;
    }

    private static function ouNulo(?string $valor): ?string
    {
        $valor = trim((string) $valor);

        return $valor === '' ? null : $valor;
    }
}
