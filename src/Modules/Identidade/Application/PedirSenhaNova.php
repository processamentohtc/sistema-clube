<?php

declare(strict_types=1);

namespace Clube\Modules\Identidade\Application;

use Clube\Kernel\Audit\AuditContext;
use Clube\Kernel\Auth\LimiteDeTentativas;
use Clube\Kernel\Tarefas\Fila;

/**
 * Caso de uso: "esqueci minha senha". Não diz se a conta existe, nem na resposta nem no tempo que
 * ela leva: a procura é feita depois, pela fila.
 */
final class PedirSenhaNova
{
    private const int POR_CONTA = 3;
    private const int POR_ENDERECO = 20;
    private const int JANELA = 3600;

    public function __construct(
        private readonly LimiteDeTentativas $limite,
        private readonly AuditContext $contexto,
        private readonly Fila $fila,
    ) {
    }

    public function executar(string $email): void
    {
        $email = mb_strtolower(trim($email));
        $marca = bin2hex(random_bytes(16));
        if ($this->limite->tentar('senha:endereco:' . $this->contexto->ip(), $marca, self::POR_ENDERECO, self::JANELA) > 0) {
            throw new \DomainException('Foram muitos pedidos. Por segurança, aguarde uma hora ou fale com a secretaria.');
        }
        // Passou do limite da conta: já há mensagens suficientes na caixa dela. A resposta é a mesma.
        if ($this->limite->tentar('senha:conta:' . $email, $marca, self::POR_CONTA, self::JANELA) === 0) {
            $this->fila->acrescentar(EnviarLinkDeSenha::NOME, ['email' => $email], hash('sha256', $email));
        }
    }
}
