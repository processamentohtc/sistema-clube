<?php

declare(strict_types=1);

namespace Clube\Kernel\Correio;

use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mailer\Transport\TransportInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;

/**
 * Envia por um servidor de e-mail (SMTP).
 */
final class CorreioSmtp implements Correio
{
    public function __construct(
        private readonly TransportInterface $transporte,
        private readonly string $remetente,
        private readonly string $assinatura,
    ) {
    }

    public function ligado(): bool
    {
        return true;
    }

    public function enviar(Carta $carta): void
    {
        $email = (new Email())
            ->from(new Address($this->remetente, $this->assinatura))
            ->to($carta->para)
            ->subject($carta->assunto)
            ->text($carta->texto($this->assinatura));
        // Mensagem automática: respostas de férias não devem voltar.
        $email->getHeaders()->addTextHeader('Auto-Submitted', 'auto-generated');

        try {
            $this->transporte->send($email);
        } catch (TransportExceptionInterface $e) {
            throw new \RuntimeException('O servidor de e-mail não aceitou a mensagem: ' . $e->getMessage(), previous: $e);
        }
    }
}
