<?php

declare(strict_types=1);

namespace Clube\Kernel\Http;

use FastRoute\Dispatcher as FastRouteDispatcher;

use function FastRoute\simpleDispatcher;

/**
 * Casa método + caminho a uma rota declarada, usando FastRoute.
 */
final class Router
{
    public const int FOUND = 0;
    public const int NOT_FOUND = 1;
    public const int METHOD_NOT_ALLOWED = 2;

    public function __construct(private readonly RouteCollector $routes)
    {
    }

    /**
     * @return array{0:int, 1:array<string,mixed>|null, 2:array<string,string>}
     */
    public function match(string $method, string $path): array
    {
        $routes = $this->routes->all();

        $dispatcher = simpleDispatcher(static function (\FastRoute\RouteCollector $r) use ($routes): void {
            foreach ($routes as $index => $route) {
                $r->addRoute($route['method'], $route['path'], $index);
            }
        });

        $info = $dispatcher->dispatch($method, rawurldecode($path));

        return match ($info[0]) {
            FastRouteDispatcher::FOUND => [self::FOUND, $routes[$info[1]], $info[2]],
            FastRouteDispatcher::METHOD_NOT_ALLOWED => [self::METHOD_NOT_ALLOWED, null, []],
            default => [self::NOT_FOUND, null, []],
        };
    }
}
