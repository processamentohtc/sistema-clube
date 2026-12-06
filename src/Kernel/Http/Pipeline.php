<?php

declare(strict_types=1);

namespace Clube\Kernel\Http;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Executa a fila de middlewares (PSR-15) e, ao final, o handler que
 * despacha para o controller. Cada middlewares decide se passa adiante.
 */
final class Pipeline implements RequestHandlerInterface
{
    /**
     * @param list<MiddlewareInterface> $queue
     */
    public function __construct(
        private array $queue,
        private readonly RequestHandlerInterface $final,
    ) {
    }

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $middleware = array_shift($this->queue);
        if ($middleware === null) {
            return $this->final->handle($request);
        }

        return $middleware->process($request, $this);
    }
}
