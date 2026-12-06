<?php

declare(strict_types=1);

namespace Clube\Kernel\Http\Middleware;

use Clube\Kernel\Config\Config;
use Nyholm\Psr7\Factory\Psr17Factory;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Psr\Log\LoggerInterface;

/**
 * Primeiro da fila: captura qualquer erro não tratado, registra no log e
 * devolve uma resposta amigável (sem jargão técnico para o usuário final).
 */
final class ErrorHandler implements MiddlewareInterface
{
    public function __construct(
        private readonly LoggerInterface $logger,
        private readonly Psr17Factory $psr17,
        private readonly Config $config,
    ) {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        try {
            return $handler->handle($request);
        } catch (\Throwable $e) {
            $this->logger->error($e->getMessage(), ['exception' => $e]);

            $response = $this->psr17->createResponse(500)
                ->withHeader('Content-Type', 'text/html; charset=utf-8');

            $debug = (bool) $this->config->get('app.debug', false);
            $response->getBody()->write(
                $debug
                    ? '<h1>Erro</h1><pre>' . htmlspecialchars((string) $e, ENT_QUOTES) . '</pre>'
                    : 'Não foi possível concluir agora. Já estamos verificando.'
            );

            return $response;
        }
    }
}
