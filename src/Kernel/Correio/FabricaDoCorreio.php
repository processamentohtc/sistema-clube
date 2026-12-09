<?php

declare(strict_types=1);

namespace Clube\Kernel\Correio;

use Clube\Kernel\Config\Config;
use Clube\Kernel\Support\EnderecoOficial;
use Psr\Log\LoggerInterface;
use Symfony\Component\Mailer\Transport;

/**
 * Escolhe como enviar pela configuração (config/correio.php). Faltando algo, não envia.
 */
final class FabricaDoCorreio
{
    public const string EM_ARQUIVO = 'arquivo';

    public function __construct(
        private readonly Config $config,
        private readonly EnderecoOficial $endereco,
        private readonly LoggerInterface $logger,
    ) {
    }

    public function criar(): Correio
    {
        $dsn = (string) $this->config->get('correio.dsn', '');
        $remetente = (string) $this->config->get('correio.remetente', '');
        $assinatura = (string) $this->config->get('app.name', '');
        if ($dsn === '' || !$this->endereco->definido()) {
            return new CorreioDesligado();
        }

        if ($dsn === self::EM_ARQUIVO) {
            if (in_array($this->config->get('app.env', 'production'), ['local', 'testing'], true)) {
                $pasta = (string) $this->config->get('correio.pasta', '');

                return new CorreioEmArquivo($pasta !== '' ? $pasta : $this->config->basePath . '/storage/correio', $assinatura);
            }
            $this->logger->error('Recusado: e-mails em arquivo só em desenvolvimento.');

            return new CorreioDesligado();
        }

        if (filter_var($remetente, FILTER_VALIDATE_EMAIL) === false) {
            $this->logger->error('CORREIO_REMETENTE precisa ser um e-mail.');

            return new CorreioDesligado();
        }

        try {
            return new CorreioSmtp(Transport::fromDsn($dsn), $remetente, $assinatura);
        } catch (\Throwable) { // a mensagem original pode conter a senha
            $this->logger->error('CORREIO_DSN não pôde ser entendido. Use como smtp://usuario:senha@servidor:587.');

            return new CorreioDesligado();
        }
    }
}
