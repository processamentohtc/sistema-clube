<?php

declare(strict_types=1);

namespace Clube\Kernel\Http\Middleware;

use Clube\Kernel\Config\Config;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Instruções de proteção ao navegador, em TODAS as respostas, inclusive as de
 * erro. Uma resposta pode definir o próprio valor (ex.: cache de página pública).
 */
final class CabecalhosDeSeguranca implements MiddlewareInterface
{
    public function __construct(private readonly Config $config)
    {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $resposta = $handler->handle($request);

        foreach ($this->cabecalhos() as $nome => $valor) {
            if (!$resposta->hasHeader($nome)) {
                $resposta = $resposta->withHeader($nome, $valor);
            }
        }

        return $resposta;
    }

    /**
     * @return array<string,string>
     */
    private function cabecalhos(): array
    {
        $destinos = implode(' ', ["'self'", ...(array) $this->config->get('seguranca.destinos_de_formulario', [])]);

        return [
            // Script só de arquivo do próprio sistema. O 'unsafe-inline' dos estilos sai na E5.5 (ADR 0010).
            // data: em imagens é dos desenhos que o Bootstrap traz dentro do CSS, como a seta das listas.
            'Content-Security-Policy' => "default-src 'self'; script-src 'self'; img-src 'self' data:; "
                . "style-src 'self' 'unsafe-inline'; object-src 'none'; base-uri 'none'; frame-ancestors 'none'; "
                . 'form-action ' . $destinos,
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'DENY',
            // Endereços de convite e comprovante são secretos: não vazam para outros sites.
            'Referrer-Policy' => 'same-origin',
            'Permissions-Policy' => 'camera=(), microphone=(), geolocation=()',
            // Dados pessoais não ficam guardados no navegador (computador compartilhado).
            'Cache-Control' => 'no-store',
        ];
    }
}
