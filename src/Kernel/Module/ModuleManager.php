<?php

declare(strict_types=1);

namespace Clube\Kernel\Module;

use Clube\Kernel\Events\EventDispatcher;
use Clube\Kernel\Http\RouteCollector;
use Psr\Container\ContainerInterface;

/**
 * Liga os módulos de config/modulos.php, entregando a cada um os pontos de extensão do
 * núcleo. Mantém a lista dos que subiram.
 */
final class ModuleManager
{
    /** @var list<string> */
    private array $ligados = [];

    public function __construct(
        private readonly ContainerInterface $container,
        private readonly RouteCollector $routes,
        private readonly EventDispatcher $events,
    ) {
    }

    /**
     * @param class-string $classe
     */
    public function register(string $classe): void
    {
        $modulo = $this->container->get($classe);
        if (!$modulo instanceof Modulo) {
            throw new \InvalidArgumentException(sprintf('%s não estende %s.', $classe, Modulo::class));
        }

        $this->routes->doModulo($modulo->nome());
        $modulo->register($this->routes, $this->events, $this->container);
        $this->routes->doModulo(null);
        $this->ligados[] = $modulo->nome();
    }

    /**
     * @return list<string>
     */
    public function ligados(): array
    {
        return $this->ligados;
    }
}
