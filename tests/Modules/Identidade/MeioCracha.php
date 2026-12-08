<?php

declare(strict_types=1);

namespace Clube\Tests\Modules\Identidade;

use Clube\Kernel\Auth\MeioDeAutenticacao;
use Clube\Kernel\Auth\ResultadoDaVerificacao;
use Clube\Kernel\Auth\TentativaDeAcesso;
use Clube\Kernel\Entrada\Leitor;
use Clube\Modules\Identidade\Domain\Credenciais;

/**
 * Meio FICTÍCIO, em duas etapas, só para os testes: informa-se o número do crachá, o
 * sistema devolve um desafio e o "aparelho" responde com ele assinado. É o mesmo
 * desenho de uma chave de acesso (passkey). Prova que um meio novo entra no sistema
 * apenas pela configuração (ADR 0008).
 */
final class MeioCracha implements MeioDeAutenticacao
{
    public function __construct(private readonly Credenciais $credenciais)
    {
    }

    public static function assinar(string $desafio, string $segredo): string
    {
        return hash_hmac('sha256', $desafio, $segredo);
    }

    public function nome(): string
    {
        return 'cracha';
    }

    public function rotulo(): string
    {
        return 'Crachá';
    }

    public function identificaSozinho(): bool
    {
        return true;
    }

    public function disponivelPara(int $usuarioId): bool
    {
        return $this->credenciais->segredo($usuarioId, 'cracha') !== null;
    }

    public function tela(): string
    {
        return 'cracha.html.twig';
    }

    public function ler(Leitor $leitor, bool $identificado): array
    {
        return [
            'numero' => $leitor->textoOpcional('numero', 'Número', 20) ?? '',
            'resposta' => $leitor->textoOpcional('resposta', 'Resposta', 64) ?? '',
        ];
    }

    public function conta(array $dados): string
    {
        return $dados['numero'] !== '' ? 'cracha:' . $dados['numero'] : '';
    }

    public function verificar(TentativaDeAcesso $tentativa): ResultadoDaVerificacao
    {
        if ($tentativa->estado === []) {
            $desafio = bin2hex(random_bytes(16));

            return ResultadoDaVerificacao::continuar(
                paraTela: ['desafio' => $desafio],
                estado: [
                    'desafio' => $desafio,
                    'numero' => $tentativa->usuarioId !== null ? (string) $tentativa->usuarioId : $tentativa->dados['numero'],
                ],
            );
        }

        $usuarioId = (int) $tentativa->estado['numero'];
        $segredo = $this->credenciais->segredo($usuarioId, 'cracha');
        $esperada = self::assinar($tentativa->estado['desafio'], $segredo ?? bin2hex(random_bytes(8)));

        return $segredo !== null && hash_equals($esperada, $tentativa->dados['resposta'])
            ? ResultadoDaVerificacao::identificada($usuarioId)
            : ResultadoDaVerificacao::recusada($usuarioId);
    }
}
