<?php

declare(strict_types=1);

namespace Clube\Kernel\Http\Middleware;

use Clube\Kernel\Config\Config;
use Nyholm\Psr7\Factory\Psr17Factory;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Recusa (413) requisição maior que o necessário, antes de qualquer processamento.
 */
final class LimitarTamanho implements MiddlewareInterface
{
    public function __construct(
        private readonly Config $config,
        private readonly Psr17Factory $psr17,
    ) {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $maximo = (int) $this->config->get('seguranca.corpo_maximo_bytes', 1_048_576);
        $declarado = (int) $request->getHeaderLine('Content-Length');

        // O tamanho declarado pode faltar ou mentir: o recebido também conta.
        if (max($declarado, (int) $request->getBody()->getSize()) <= $maximo) {
            return $handler->handle($request);
        }

        $resposta = $this->psr17->createResponse(413)
            ->withHeader('Content-Type', 'text/html; charset=utf-8');
        $resposta->getBody()->write('O conteúdo enviado é grande demais. Reduza o texto e tente novamente.');

        return $resposta;
    }
}
