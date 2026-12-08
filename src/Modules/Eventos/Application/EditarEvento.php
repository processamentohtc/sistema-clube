<?php

declare(strict_types=1);

namespace Clube\Modules\Eventos\Application;

use Clube\Kernel\Events\EventDispatcher;
use Clube\Modules\Eventos\Domain\Evento;
use Clube\Modules\Eventos\Domain\EventoAtualizado;
use Clube\Modules\Eventos\Domain\EventoRepository;
use Clube\Modules\Eventos\Domain\SituacaoEvento;
use Clube\Shared\Dinheiro;

/**
 * Caso de uso: editar um evento existente (inclui publicar, via situação).
 * Cancelar tem caminho próprio (CancelarEvento), que exige o motivo.
 */
final class EditarEvento
{
    public function __construct(
        private readonly EventoRepository $eventos,
        private readonly EventDispatcher $events,
    ) {
    }

    public function executar(int $id, AtualizacaoEvento $dados): void
    {
        $existente = $this->eventos->porId($id);
        if ($existente === null) {
            throw new \DomainException('Evento não encontrado.');
        }

        $situacao = EntradaEvento::situacao($dados->situacao);
        if ($situacao === SituacaoEvento::Cancelado && $existente->situacao() !== $situacao) {
            throw new \DomainException('Para cancelar, use o botão “Cancelar evento”, que pede o motivo.');
        }

        $evento = new Evento(
            id: $id,
            titulo: $dados->titulo,
            inicioEm: EntradaEvento::dataObrigatoria($dados->inicioEm),
            taxaAssociado: Dinheiro::deTexto($dados->taxaAssociado),
            taxaConvidado: Dinheiro::deTexto($dados->taxaConvidado),
            descricao: self::ouNulo($dados->descricao),
            local: self::ouNulo($dados->local),
            inscricoesAte: EntradaEvento::dataOpcional($dados->inscricoesAte),
            vagas: $dados->vagas,
            situacao: $situacao,
        );

        $this->eventos->salvar($evento);

        [$antes, $depois] = [$existente->paraAuditoria(), $evento->paraAuditoria()];
        if ($antes !== $depois) {
            $this->events->dispatch(new EventoAtualizado($id, $evento->titulo(), $situacao->rotulo(), $antes, $depois));
        }
    }

    private static function ouNulo(?string $valor): ?string
    {
        $valor = trim((string) $valor);

        return $valor === '' ? null : $valor;
    }
}
