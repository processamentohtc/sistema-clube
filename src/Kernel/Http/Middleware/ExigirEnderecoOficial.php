<?php

declare(strict_types=1);

namespace Clube\Kernel\Http\Middleware;

use Clube\Kernel\Config\Config;
use Clube\Kernel\Support\EnderecoOficial;
use Nyholm\Psr7\Factory\Psr17Factory;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Em produção, o sistema só atende por HTTPS e pelo endereço oficial (ADR 0013). Quem chega de
 * outro jeito é levado ao certo. Envio de formulário por HTTP não é atendido nem repetido: a senha
 * já teria viajado aberta, e a pessoa recomeça na página segura.
 */
final class ExigirEnderecoOficial implements MiddlewareInterface
{
    public function __construct(
        private readonly EnderecoOficial $endereco,
        private readonly Config $config,
        private readonly Psr17Factory $psr17,
    ) {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        if ($this->config->get('app.env', 'production') !== 'production' || !$this->endereco->comHttps()) {
            return $handler->handle($request);
        }

        $hosts = $request->getHeader('Host');
        if ($this->segura($request) && strcasecmp((string) end($hosts), $this->endereco->host()) === 0) {
            return $handler->handle($request)->withHeader('Strict-Transport-Security', 'max-age=31536000');
        }

        $leitura = in_array($request->getMethod(), ['GET', 'HEAD'], true);
        $consulta = $request->getUri()->getQuery();
        $caminho = '/' . ltrim($request->getUri()->getPath(), '/'); // "//outro.site" não vira outro site

        return $this->psr17->createResponse($leitura ? 301 : 303)->withHeader(
            'Location',
            $this->endereco->completo($leitura ? $caminho . ($consulta === '' ? '' : '?' . $consulta) : '/'),
        );
    }

    /**
     * O proxy declarado em APP_PROXIES diz como o visitante chegou a ele. De qualquer outro, o
     * cabeçalho não vale. Se o proxy não diz, a proteção é dele: redirecionar daria uma volta sem fim.
     */
    private function segura(ServerRequestInterface $request): bool
    {
        $https = strtolower((string) ($request->getServerParams()['HTTPS'] ?? ''));
        if ($https !== '' && $https !== 'off') {
            return true;
        }
        $proxies = array_map(trim(...), explode(',', (string) $this->config->get('app.proxies', '')));
        $origem = (string) ($request->getServerParams()['REMOTE_ADDR'] ?? '');

        return $origem !== '' && in_array($origem, $proxies, true)
            && strtolower($request->getHeaderLine('X-Forwarded-Proto') ?: 'https') === 'https';
    }
}
