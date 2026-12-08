<?php

declare(strict_types=1);

namespace Clube\Kernel\Module;

/**
 * Dados fictícios de um módulo, só para desenvolvimento e testes. Pode rodar várias
 * vezes: não duplica o que já existe.
 */
interface DadosDeDemonstracao
{
    /**
     * Menor roda antes. Use 50, ou mais se precisar dos dados de outro módulo.
     */
    public function ordem(): int;

    /**
     * @return string o que foi garantido, em uma frase
     */
    public function criar(): string;
}
