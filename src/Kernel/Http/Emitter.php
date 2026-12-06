<?php

declare(strict_types=1);

namespace Clube\Kernel\Http;

use Psr\Http\Message\ResponseInterface;

/**
 * Envia uma resposta PSR-7 para o cliente (status, cabeçalhos e corpo).
 */
final class Emitter
{
    public function emit(ResponseInterface $response): void
    {
        if (!headers_sent()) {
            http_response_code($response->getStatusCode());
            foreach ($response->getHeaders() as $name => $values) {
                foreach ($values as $value) {
                    header(sprintf('%s: %s', $name, $value), false);
                }
            }
        }

        echo (string) $response->getBody();
    }
}
