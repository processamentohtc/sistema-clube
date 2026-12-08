<?php

declare(strict_types=1);

namespace Clube\Kernel\Entrada;

/**
 * Contrato de validação de um campo de texto. Uma biblioteca externa pode ser
 * usada por trás dele. Para regra que já existe em um objeto de valor, use {@see Aceito}.
 */
interface Regra
{
    /**
     * @param string $valor já normalizado e não vazio
     * @return string|null mensagem para a pessoa, ou nulo se o valor serve
     */
    public function conferir(string $valor): ?string;
}
