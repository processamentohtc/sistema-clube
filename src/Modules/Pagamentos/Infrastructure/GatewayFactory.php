<?php

declare(strict_types=1);

namespace Clube\Modules\Pagamentos\Infrastructure;

use Clube\Kernel\Config\Config;
use Clube\Modules\Pagamentos\Domain\GatewayPagamento;
use Psr\Log\LoggerInterface;

/**
 * Escolhe o provedor pela configuração (config/pagamentos.php). Na dúvida,
 * desliga o pagamento online — nunca improvisa um provedor.
 */
final class GatewayFactory
{
    private const array AMBIENTES_DE_TESTE = ['local', 'testing'];

    public function __construct(
        private readonly Config $config,
        private readonly LoggerInterface $logger,
    ) {
    }

    public function criar(): GatewayPagamento
    {
        $provedor = (string) $this->config->get('pagamentos.provedor', 'nenhum');

        if ($provedor === 'nenhum' || $provedor === '') {
            return new GatewayIndisponivel();
        }

        if ($provedor === GatewaySimulado::PROVEDOR) {
            $ambiente = $this->config->get('app.env', 'production');
            if (in_array($ambiente, self::AMBIENTES_DE_TESTE, true)) {
                return new GatewaySimulado((string) $this->config->get('pagamentos.segredo', ''));
            }
            $this->logger->error('O provedor de pagamento simulado é proibido fora do ambiente de desenvolvimento.');

            return new GatewayIndisponivel();
        }

        $this->logger->error('Provedor de pagamento desconhecido na configuração.', ['provedor' => $provedor]);

        return new GatewayIndisponivel();
    }
}
