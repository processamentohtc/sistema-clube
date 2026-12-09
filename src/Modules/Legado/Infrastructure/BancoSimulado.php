<?php

declare(strict_types=1);

namespace Clube\Modules\Legado\Infrastructure;

use Clube\Modules\Legado\Domain\BancoDoLegado;
use Clube\Modules\Mensalidades\Domain\FonteForaDoAr;

/**
 * Faz o papel do sistema em Delphi no DESENVOLVIMENTO, com as manias que se esperam dele: texto
 * com espaços sobrando, CPF como número e sem os zeros. O estado fica em um arquivo, que o comando
 * legado:simular altera. Os dados são fictícios. Nunca roda em produção ({@see FabricaDaFonte}).
 */
final class BancoSimulado implements BancoDoLegado
{
    private const array INICIAL = [
        'no_ar' => true,
        'linhas' => [
            ['CODIGO' => '000457    ', 'CPF' => '529.982.247-25', 'SITUACAO' => 'D', 'ABERTO_DESDE' => null],
            ['CODIGO' => '001208    ', 'CPF' => 16899535009, 'SITUACAO' => 'A', 'ABERTO_DESDE' => '2026-11-05'],
            ['CODIGO' => '000031    ', 'CPF' => 1234567890, 'SITUACAO' => 'D', 'ABERTO_DESDE' => ''], // 012.345.678-90
        ],
    ];

    public function __construct(private readonly string $arquivo)
    {
    }

    public function porCodigos(array $codigos): array
    {
        return $this->procurar(static fn (array $l): bool => in_array(trim((string) $l['CODIGO']), $codigos, true));
    }

    public function porCpfs(array $cpfs): array
    {
        return $this->procurar(static fn (array $l): bool => in_array(self::numeros($l['CPF']), $cpfs, true));
    }

    public function porNoAr(bool $noAr): void
    {
        $this->gravar(['no_ar' => $noAr] + $this->estado());
    }

    /**
     * Cria ou troca a linha de um CPF.
     *
     * @param array<string,mixed> $colunas
     */
    public function trocar(string $cpf, array $colunas): void
    {
        $estado = $this->estado();
        foreach ($estado['linhas'] as $i => $linha) {
            if (self::numeros($linha['CPF']) === $cpf) {
                $estado['linhas'][$i] = $colunas + $linha;
                $this->gravar($estado);

                return;
            }
        }
        $estado['linhas'][] = $colunas + ['CODIGO' => sprintf('%06d', 900000 + count($estado['linhas'])), 'CPF' => $cpf, 'SITUACAO' => 'D', 'ABERTO_DESDE' => null];
        $this->gravar($estado);
    }

    /**
     * @param \Closure(array<string,mixed>): bool $serve
     * @return list<array<string,mixed>>
     */
    private function procurar(\Closure $serve): array
    {
        $estado = $this->estado();
        if (!$estado['no_ar']) {
            throw new FonteForaDoAr('O simulador está fora do ar.');
        }

        return array_values(array_filter($estado['linhas'], $serve));
    }

    /**
     * @return array{no_ar:bool, linhas:list<array<string,mixed>>}
     */
    private function estado(): array
    {
        if (!is_file($this->arquivo)) {
            return self::INICIAL;
        }
        /** @var array{no_ar:bool, linhas:list<array<string,mixed>>} $estado */
        $estado = json_decode((string) file_get_contents($this->arquivo), true, 16, JSON_THROW_ON_ERROR);

        return $estado;
    }

    /**
     * @param array<string,mixed> $estado
     */
    private function gravar(array $estado): void
    {
        file_put_contents($this->arquivo, json_encode($estado, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), LOCK_EX);
    }

    private static function numeros(mixed $cpf): string
    {
        return str_pad((string) preg_replace('/\D/', '', is_scalar($cpf) ? (string) $cpf : ''), 11, '0', STR_PAD_LEFT);
    }
}
