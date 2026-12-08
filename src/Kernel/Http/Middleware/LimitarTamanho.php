<?php

declare(strict_types=1);

namespace Clube\Kernel\Http\Middleware;

use Clube\Kernel\Config\Config;
use Clube\Kernel\Http\PaginaDeErro;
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
        private readonly PaginaDeErro $erros,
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

        return $this->erros->responder($request, 413, 'O conteúdo enviado é grande demais. Reduza o texto e tente novamente.');
    }
}
