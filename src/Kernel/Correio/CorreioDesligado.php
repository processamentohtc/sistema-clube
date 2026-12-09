<?php

declare(strict_types=1);

namespace Clube\Kernel\Correio;

final class CorreioDesligado implements Correio
{
    public function ligado(): bool
    {
        return false;
    }

    public function enviar(Carta $carta): void
    {
        throw new \RuntimeException('O envio de e-mail não está configurado (CORREIO_DSN, CORREIO_REMETENTE e APP_URL).');
    }
}
