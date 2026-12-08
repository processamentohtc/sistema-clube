<?php

declare(strict_types=1);

namespace Clube\Modules\Identidade\Infrastructure;

use Clube\Kernel\Auth\MeioDeAutenticacao;
use Clube\Kernel\Auth\ResultadoDaVerificacao;
use Clube\Kernel\Auth\TentativaDeAcesso;
use Clube\Kernel\Entrada\Leitor;
use Clube\Modules\Identidade\Domain\Contas;
use Clube\Modules\Identidade\Domain\Credenciais;
use Clube\Modules\Identidade\Domain\ProtetorDeSenha;

/**
 * E-mail e senha. Guarda só o hash (argon2id).
 */
final class MeioSenha implements MeioDeAutenticacao, ProtetorDeSenha
{
    public const string NOME = 'senha';

    /**
     * Hash de uma senha aleatória descartada. Conferir contra ele quando a conta
     * não existe iguala o tempo de resposta, que assim não revela quem tem conta.
     */
    private const string HASH_DE_NINGUEM
        = '$argon2id$v=19$m=65536,t=4,p=1$REtGd1ZNRW5TNGoxaTBMNA$so9UrK1TnKjlgfpruNHFNxfWv0k4Cx4+bOZMXVhJ79c';

    public function __construct(
        private readonly Contas $contas,
        private readonly Credenciais $credenciais,
    ) {
    }

    public function nome(): string
    {
        return self::NOME;
    }

    public function rotulo(): string
    {
        return 'E-mail e senha';
    }

    public function identificaSozinho(): bool
    {
        return true;
    }

    public function disponivelPara(int $usuarioId): bool
    {
        return $this->credenciais->segredo($usuarioId, self::NOME) !== null;
    }

    public function tela(): string
    {
        return '@Identidade/meios/senha.html.twig';
    }

    public function ler(Leitor $leitor, bool $identificado): array
    {
        return [
            'email' => $identificado ? '' : $leitor->texto('email', 'E-mail', 254),
            'senha' => $leitor->segredo('senha', 'Senha'),
        ];
    }

    public function conta(array $dados): string
    {
        return mb_strtolower($dados['email'] ?? '');
    }

    public function verificar(TentativaDeAcesso $tentativa): ResultadoDaVerificacao
    {
        $usuarioId = $tentativa->usuarioId ?? $this->contas->idPorEmail($tentativa->dados['email'] ?? '');
        $hash = $usuarioId !== null ? $this->credenciais->segredo($usuarioId, self::NOME) : null;

        $senha = $tentativa->dados['senha'] ?? '';
        $confere = password_verify($senha, $hash ?? self::HASH_DE_NINGUEM);
        if ($usuarioId === null || $hash === null || !$confere) {
            return ResultadoDaVerificacao::recusada($usuarioId);
        }

        // Se o custo recomendado do hash subiu, aproveita que a senha está à mão.
        if (password_needs_rehash($hash, PASSWORD_ARGON2ID)) {
            $this->credenciais->definir($usuarioId, self::NOME, $this->proteger($senha));
        }
        $this->credenciais->registrarUso($usuarioId, self::NOME);

        return ResultadoDaVerificacao::identificada($usuarioId);
    }

    public function meio(): string
    {
        return self::NOME;
    }

    public function proteger(#[\SensitiveParameter] string $senha): string
    {
        return password_hash($senha, PASSWORD_ARGON2ID);
    }
}
