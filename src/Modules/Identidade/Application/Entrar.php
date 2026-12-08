<?php

declare(strict_types=1);

namespace Clube\Modules\Identidade\Application;

use Clube\Kernel\Audit\AuditContext;
use Clube\Kernel\Auth\LimiteDeTentativas;
use Clube\Kernel\Auth\SessionAuth;
use Clube\Kernel\Config\Config;
use Clube\Kernel\Events\EventDispatcher;
use Clube\Modules\Identidade\Domain\LoginRealizado;
use Clube\Modules\Identidade\Domain\LoginRecusado;

/**
 * Caso de uso: entrar com e-mail e senha, com limite de tentativas e auditoria.
 * Limite e auditoria ficam aqui, fora da conferência da senha, para valerem
 * também aos próximos meios de autenticação (ADR 0008).
 */
final class Entrar
{
    private const int TAMANHO_MAXIMO = 1024;

    public function __construct(
        private readonly SessionAuth $auth,
        private readonly LimiteDeTentativas $limite,
        private readonly AuditContext $contexto,
        private readonly EventDispatcher $events,
        private readonly Config $config,
    ) {
    }

    public function executar(string $email, string $senha): ResultadoDaEntrada
    {
        // Nada a conferir: não gasta tentativa. O tamanho evita que um texto
        // gigante ocupe o servidor no cálculo da senha.
        if (
            $email === '' || $senha === ''
            || strlen($email) > self::TAMANHO_MAXIMO || strlen($senha) > self::TAMANHO_MAXIMO
        ) {
            return ResultadoDaEntrada::recusada();
        }

        $ip = $this->contexto->ip();
        $chaveDaConta = 'login:conta:' . mb_strtolower($email) . '|' . $ip;
        $marca = bin2hex(random_bytes(16));

        $espera = $this->tentar($chaveDaConta, $marca, 'por_conta', 5)
            ?: $this->tentar('login:endereco:' . $ip, $marca, 'por_endereco', 50);
        if ($espera > 0) {
            $this->limite->desfazer($marca);

            return ResultadoDaEntrada::bloqueada($espera);
        }

        if (!$this->auth->entrar($email, $senha)) {
            $this->events->dispatch(new LoginRecusado($this->auth->nomeDaConta($email)));

            return ResultadoDaEntrada::recusada();
        }

        // Quem acertou não conta contra os outros da mesma rede.
        $this->limite->limpar($chaveDaConta);
        $this->limite->desfazer($marca);
        $this->events->dispatch(new LoginRealizado((string) $this->auth->nomeDaConta($email)));

        return ResultadoDaEntrada::aceita();
    }

    private function tentar(string $chave, string $marca, string $tipo, int $padrao): int
    {
        return $this->limite->tentar(
            $chave,
            $marca,
            (int) $this->config->get('autenticacao.tentativas.' . $tipo, $padrao),
            (int) $this->config->get('autenticacao.tentativas.janela_segundos', 900),
        );
    }
}
