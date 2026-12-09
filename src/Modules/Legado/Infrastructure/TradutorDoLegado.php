<?php

declare(strict_types=1);

namespace Clube\Modules\Legado\Infrastructure;

use Clube\Kernel\Integracao\Vinculos;
use Clube\Modules\Legado\Domain\BancoDoLegado;
use Clube\Modules\Mensalidades\Domain\FonteDeMensalidades;
use Clube\Modules\Mensalidades\Domain\RespostaDaFonte;
use Clube\Modules\Mensalidades\Domain\SituacaoDasMensalidades;
use Clube\Modules\Mensalidades\Domain\SituacaoInformada;
use Clube\Shared\Cpf;

/**
 * Traduz o que o sistema em Delphi diz para os termos do clube (ADR 0009).
 *
 * Na dúvida sobre de quem é uma linha, não responde: mostrar a dívida de outra pessoa é pior do
 * que não mostrar nada. A dúvida vira um problema, que alguém resolve.
 */
final class TradutorDoLegado implements FonteDeMensalidades
{
    public const string SISTEMA = 'legado';
    public const string ASSOCIADO = 'associado';

    /** @var array<int,SituacaoInformada> */
    private array $situacoes = [];

    /** @var list<string> */
    private array $problemas = [];

    public function __construct(
        private readonly BancoDoLegado $banco,
        private readonly Vinculos $vinculos,
    ) {
    }

    public function ligada(): bool
    {
        return true;
    }

    public function consultar(array $cpfs): RespostaDaFonte
    {
        $this->situacoes = [];
        $this->problemas = [];

        $semVinculo = $this->peloCodigo($cpfs);
        $this->peloCpf($semVinculo);

        return new RespostaDaFonte($this->situacoes, $this->problemas);
    }

    /**
     * Quem já foi reconhecido antes é procurado pela chave de lá.
     *
     * @param array<int,Cpf> $cpfs
     * @return array<int,Cpf> os que é preciso procurar pelo CPF
     */
    private function peloCodigo(array $cpfs): array
    {
        $codigos = $this->vinculos->externos(TradutorDoLegado::SISTEMA, TradutorDoLegado::ASSOCIADO, array_keys($cpfs));
        $linhas = $codigos === [] ? [] : $this->lidas($this->banco->porCodigos(array_values($codigos)), $ilegiveis);
        $restam = array_diff_key($cpfs, $codigos);

        foreach ($codigos as $id => $codigo) {
            $dele = array_values(array_filter($linhas, static fn (LinhaDoLegado $l): bool => $l->codigo === $codigo));
            if ($dele === []) {
                $restam[$id] = $cpfs[$id]; // pode ter sido recadastrado com outra chave
            } elseif ($dele[0]->cpf !== $cpfs[$id]->valor()) {
                $this->problemas[] = sprintf('O código %s tem um CPF diferente do associado nº %d.', $codigo, $id);
            } else {
                $this->responder($id, $dele[0]);
            }
        }

        return $restam;
    }

    /**
     * @param array<int,Cpf> $cpfs
     */
    private function peloCpf(array $cpfs): void
    {
        if ($cpfs === []) {
            return;
        }
        $linhas = $this->lidas(
            $this->banco->porCpfs(array_values(array_map(static fn (Cpf $cpf): string => $cpf->valor(), $cpfs))),
            $ilegiveis,
        );

        foreach ($cpfs as $id => $cpf) {
            $dele = array_values(array_filter($linhas, static fn (LinhaDoLegado $l): bool => $l->cpf === $cpf->valor()));
            if ($dele === []) {
                if ($ilegiveis === 0) { // uma linha ilegível pode ser a dele
                    $this->situacoes[$id] = new SituacaoInformada(SituacaoDasMensalidades::NaoEncontrado);
                }
            } elseif (count($dele) > 1) {
                $this->problemas[] = sprintf(
                    'O associado nº %d tem mais de um cadastro no sistema de mensalidades (códigos %s).',
                    $id,
                    implode(', ', array_map(static fn (LinhaDoLegado $l): string => $l->codigo, $dele)),
                );
            } elseif (!$this->vinculos->ligar(self::SISTEMA, self::ASSOCIADO, $dele[0]->codigo, $id)) {
                $this->problemas[] = sprintf('O código %s já é de outro associado, e não do nº %d.', $dele[0]->codigo, $id);
            } else {
                $this->responder($id, $dele[0]);
            }
        }
    }

    private function responder(int $id, LinhaDoLegado $linha): void
    {
        if ($linha->informada === null) {
            $this->problemas[] = sprintf('O cadastro de código %s veio com uma situação ou data que não entendemos.', $linha->codigo);
        } else {
            $this->situacoes[$id] = $linha->informada;
        }
    }

    /**
     * @param list<array<string,mixed>> $brutas
     * @param-out int $ilegiveis quantas nem dá para saber de quem são
     * @return list<LinhaDoLegado>
     */
    private function lidas(array $brutas, ?int &$ilegiveis): array
    {
        $linhas = array_values(array_filter(array_map(LinhaDoLegado::ler(...), $brutas), static fn (?LinhaDoLegado $l): bool => $l !== null));
        $ilegiveis = count($brutas) - count($linhas);
        if ($ilegiveis > 0) {
            $this->problemas[] = sprintf('Cadastros que vieram sem código ou com CPF inválido: %d.', $ilegiveis);
        }

        return $linhas;
    }
}
