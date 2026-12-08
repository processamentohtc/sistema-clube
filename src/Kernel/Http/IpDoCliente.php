<?php

declare(strict_types=1);

namespace Clube\Kernel\Http;

use Clube\Kernel\Config\Config;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Endereço de quem fez a requisição. X-Forwarded-For pode ser forjado por
 * qualquer um: só vale quando a conexão vem de um proxy declarado em APP_PROXIES,
 * e então é lido da direita (o que o proxy anotou) para a esquerda.
 */
final class IpDoCliente
{
    public function __construct(private readonly Config $config)
    {
    }

    public function de(ServerRequestInterface $request): string
    {
        $ip = (string) ($request->getServerParams()['REMOTE_ADDR'] ?? 'desconhecido');
        $proxies = array_filter(array_map('trim', explode(',', (string) $this->config->get('app.proxies', ''))));

        $cadeia = array_map('trim', explode(',', $request->getHeaderLine('X-Forwarded-For')));
        while (in_array($ip, $proxies, true) && $cadeia !== []) {
            $anterior = array_pop($cadeia);
            if (filter_var($anterior, FILTER_VALIDATE_IP) === false) {
                break;
            }
            $ip = $anterior;
        }

        return $ip;
    }
}
