<?php

declare(strict_types=1);

namespace Clube\Kernel\Correio;

/**
 * Para desenvolver: cada e-mail vira um arquivo, e nada sai do computador.
 */
final class CorreioEmArquivo implements Correio
{
    public function __construct(
        private readonly string $pasta,
        private readonly string $assinatura,
    ) {
    }

    public function ligado(): bool
    {
        return true;
    }

    public function enviar(Carta $carta): void
    {
        if (!is_dir($this->pasta) && !@mkdir($this->pasta, 0700, true) && !is_dir($this->pasta)) {
            throw new \RuntimeException('Não foi possível criar a pasta dos e-mails de desenvolvimento.');
        }
        file_put_contents(
            sprintf('%s/%s-%s.txt', $this->pasta, date('Ymd-His'), bin2hex(random_bytes(3))),
            "Para: {$carta->para}\nAssunto: {$carta->assunto}\n\n" . $carta->texto($this->assinatura),
        );
    }
}
