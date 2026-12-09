<?php

declare(strict_types=1);

namespace Clube\Kernel\Correio;

/**
 * Porta para enviar e-mail. Chame de dentro de uma Tarefa, nunca durante o clique: o servidor de
 * e-mail pode demorar ou estar fora do ar, e a fila tenta de novo (ADR 0021).
 */
interface Correio
{
    /**
     * Há por onde enviar? Sem isso, as telas não oferecem o que depende de e-mail.
     */
    public function ligado(): bool;

    /**
     * @throws \RuntimeException se não foi aceito para envio
     */
    public function enviar(Carta $carta): void;
}
