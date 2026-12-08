<?php

declare(strict_types=1);

namespace Clube\Kernel\Auth;

/**
 * Contador de tentativas por chave, em uma janela de tempo. Serve a qualquer
 * meio de autenticação (ADR 0008) e pode trocar de armazenamento.
 */
interface LimiteDeTentativas
{
    /**
     * Conta a tentativa ANTES de ela ser avaliada, para que pedidos simultâneos
     * não passem do limite. A tentativa bloqueada não é contada: insistir não
     * prolonga o bloqueio.
     *
     * @param string $marca identifica a tentativa, para {@see desfazer}
     * @return int 0 se permitida; senão, segundos até poder tentar de novo
     */
    public function tentar(string $chave, string $marca, int $limite, int $janelaSegundos): int;

    /**
     * Retira a tentativa de todas as chaves em que foi contada.
     */
    public function desfazer(string $marca): void;

    /**
     * Zera a contagem da chave.
     */
    public function limpar(string $chave): void;
}
