<?php

declare(strict_types=1);

namespace Clube\Tests\Modules\Identidade;

use Clube\Kernel\Auth\MeioDeAutenticacao;
use Clube\Kernel\Auth\ResultadoDaVerificacao;
use Clube\Kernel\Auth\TentativaDeAcesso;
use Clube\Kernel\Entrada\Leitor;
use Clube\Modules\Identidade\Domain\Credenciais;

/**
 * Meio FICTÍCIO, só para os testes: um código fixo, que não identifica ninguém sozinho
 * e por isso só serve de segundo fator ou confirmação.
 */
final class MeioCodigo implements MeioDeAutenticacao
{
    public function __construct(private readonly Credenciais $credenciais)
    {
    }

    public function nome(): string
    {
        return 'codigo';
    }

    public function rotulo(): string
    {
        return 'Código';
    }

    public function identificaSozinho(): bool
    {
        return false;
    }

    public function disponivelPara(int $usuarioId): bool
    {
        return $this->credenciais->segredo($usuarioId, 'codigo') !== null;
    }

    public function tela(): string
    {
        return 'codigo.html.twig';
    }

    public function ler(Leitor $leitor, bool $identificado): array
    {
        return ['codigo' => $leitor->texto('codigo', 'Código', 10)];
    }

    public function conta(array $dados): string
    {
        return '';
    }

    public function verificar(TentativaDeAcesso $tentativa): ResultadoDaVerificacao
    {
        $usuarioId = $tentativa->usuarioId;
        if ($usuarioId === null) {
            return ResultadoDaVerificacao::recusada();
        }
        $certo = $this->credenciais->segredo($usuarioId, 'codigo');

        return $certo !== null && hash_equals($certo, $tentativa->dados['codigo'])
            ? ResultadoDaVerificacao::identificada($usuarioId)
            : ResultadoDaVerificacao::recusada($usuarioId);
    }
}
