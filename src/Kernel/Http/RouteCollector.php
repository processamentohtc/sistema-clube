<?php

declare(strict_types=1);

namespace Clube\Kernel\Http;

/**
 * Acumula as rotas declaradas pelos módulos. Cada rota tem um handler
 * ([Controller::class, 'metodo'] ou callable) e opções (ex.: 'public',
 * 'permission') lidas pelos middlewares de autorização.
 *
 * @phpstan-type Rota array{method:string, path:string, handler:mixed, opts:array<string,mixed>}
 */
final class RouteCollector
{
    /** @var list<Rota> */
    private array $routes = [];

    /**
     * @param array{0:class-string,1:string}|callable $handler
     * @param array<string,mixed> $opts
     */
    public function add(string $method, string $path, array|callable $handler, array $opts = []): void
    {
        $this->routes[] = [
            'method' => strtoupper($method),
            'path' => $path,
            'handler' => $handler,
            'opts' => $opts,
        ];
    }

    /**
     * @param array{0:class-string,1:string}|callable $handler
     * @param array<string,mixed> $opts
     */
    public function get(string $path, array|callable $handler, array $opts = []): void
    {
        $this->add('GET', $path, $handler, $opts);
    }

    /**
     * @param array{0:class-string,1:string}|callable $handler
     * @param array<string,mixed> $opts
     */
    public function post(string $path, array|callable $handler, array $opts = []): void
    {
        $this->add('POST', $path, $handler, $opts);
    }

    /**
     * @param array{0:class-string,1:string}|callable $handler
     * @param array<string,mixed> $opts
     */
    public function put(string $path, array|callable $handler, array $opts = []): void
    {
        $this->add('PUT', $path, $handler, $opts);
    }

    /**
     * @param array{0:class-string,1:string}|callable $handler
     * @param array<string,mixed> $opts
     */
    public function delete(string $path, array|callable $handler, array $opts = []): void
    {
        $this->add('DELETE', $path, $handler, $opts);
    }

    /**
     * @return list<Rota>
     */
    public function all(): array
    {
        return $this->routes;
    }
}
