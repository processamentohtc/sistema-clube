<?php

declare(strict_types=1);

namespace Clube\Kernel\Support;

/**
 * O que um módulo oferece às telas dos OUTROS. Na tela, servico('pagamentos') devolve o
 * que o módulo registrou, ou nada se ele estiver desligado:
 *
 *     {% set pagamentos = servico('pagamentos') %}
 *     {% if pagamentos and pagamentos.online %}...
 */
final class ServicosDeTela
{
    /** @var array<string,\Closure(): object> */
    private array $servicos = [];

    /**
     * @param \Closure(): object $criar só é chamada se uma tela pedir
     */
    public function oferecer(string $nome, \Closure $criar): void
    {
        $this->servicos[$nome] = $criar;
    }

    public function pedir(string $nome): ?object
    {
        return isset($this->servicos[$nome]) ? ($this->servicos[$nome])() : null;
    }
}
