<?php

declare(strict_types=1);

namespace Clube\Modules\Inscricoes\Application;

use Clube\Modules\Associados\Domain\AssociadoRepository;
use Clube\Modules\Inscricoes\Domain\Inscricao;
use Clube\Modules\Inscricoes\Domain\PessoaInscrita;

/**
 * Descobre quem é quem em um conjunto de inscrições, com uma consulta só.
 */
final class PessoasInscritas
{
    public function __construct(private readonly AssociadoRepository $associados)
    {
    }

    public function de(Inscricao $inscricao): PessoaInscrita
    {
        return $this->deVarias([$inscricao])[0];
    }

    /**
     * @param list<Inscricao> $inscricoes
     * @return list<PessoaInscrita> na mesma ordem
     */
    public function deVarias(array $inscricoes): array
    {
        $associados = $this->associados->porIds(array_values(array_filter(
            array_map(static fn (Inscricao $i): ?int => $i->associadoId(), $inscricoes),
            static fn (?int $id): bool => $id !== null,
        )));

        return array_map(static function (Inscricao $inscricao) use ($associados): PessoaInscrita {
            $convidado = $inscricao->convidado();
            if ($inscricao->ehConvidado()) {
                return new PessoaInscrita($convidado->nome ?? 'Convidado', true, $convidado?->telefone, $convidado?->email);
            }
            $associado = $associados[(int) $inscricao->associadoId()] ?? null;

            return $associado === null
                ? new PessoaInscrita('Associado excluído', false)
                : new PessoaInscrita($associado->nome(), false, $associado->telefone(), $associado->email(), $associado->id());
        }, $inscricoes);
    }
}
