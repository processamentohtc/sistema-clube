<?php

declare(strict_types=1);

namespace Clube\Kernel\Audit;

/**
 * Contexto do ator da requisição em curso (quem, de onde, com qual agente).
 *
 * É preenchido uma vez por requisição (pelo middleware de auditoria) e lido ao
 * registrar EVENTOS DE DOMÍNIO, que acontecem dentro dos casos de uso e não
 * têm acesso ao HTTP. Fora de uma requisição (CLI, seed), fica no padrão
 * "Sistema". É uma instância única gerenciada pelo container (não estado global).
 */
final class AuditContext
{
    public const string PESSOA = 'pessoa';
    public const string VISITANTE = 'visitante'; // não entrou no sistema
    public const string INTEGRACAO = 'integracao'; // outro sistema, com token
    public const string SISTEMA = 'sistema'; // comando no servidor

    private string $usuario = 'Sistema';
    private ?int $usuarioId = null;
    private string $ip = 'interno';
    private string $userAgent = 'CLI';
    private string $origem = self::SISTEMA;
    private int $fatos = 0;

    public function definir(string $usuario, ?int $usuarioId, string $ip, string $userAgent, string $origem = self::PESSOA): void
    {
        $this->origem = $origem;
        $this->fatos = 0;
        $this->usuario = $usuario;
        $this->usuarioId = $usuarioId;
        $this->ip = $ip;
        $this->userAgent = $userAgent;
    }

    /**
     * A pessoa acabou de se identificar no meio da requisição (entrou no sistema).
     */
    public function identificar(string $usuario, int $usuarioId): void
    {
        $this->usuario = $usuario;
        $this->usuarioId = $usuarioId;
        $this->origem = self::PESSOA;
    }

    public function contarFato(): void
    {
        $this->fatos++;
    }

    /**
     * Já há um fato desta requisição na trilha? Então ele conta melhor do que "enviou o formulário".
     */
    public function teveFato(): bool
    {
        return $this->fatos > 0;
    }

    public function origem(): string
    {
        return $this->origem;
    }

    public function usuario(): string
    {
        return $this->usuario;
    }

    public function usuarioId(): ?int
    {
        return $this->usuarioId;
    }

    public function ip(): string
    {
        return $this->ip;
    }

    public function userAgent(): string
    {
        return $this->userAgent;
    }
}
