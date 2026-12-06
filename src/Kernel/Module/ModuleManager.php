<?php

declare(strict_types=1);

namespace Clube\Kernel\Module;

use Clube\Kernel\Events\EventDispatcher;
use Clube\Kernel\Http\RouteCollector;
use Psr\Container\ContainerInterface;

/**
 * Registra os módulos ativos, entregando a cada um os pontos de extensão
 * do núcleo (rotas e eventos). Mantém a lista dos que subiram.
 */
final class ModuleManager
{
    /** @var list<string> */
    private array $booted = [];

    public function __construct(
        private readonly ContainerInterface $container,
        private readonly RouteCollector $routes,
        private readonly EventDispatcher $events,
    ) {
    }

    public function register(string $moduleClass): void
    {
        $module = $this->container->get($moduleClass);
        if (!$module instanceof ModuleInterface) {
            throw new \InvalidArgumentException(
                sprintf('%s não implementa ModuleInterface.', $moduleClass)
            );
        }

        $module->register($this->routes, $this->events, $this->container);
        $this->booted[] = $module->name();
    }

    /**
     * @return list<string>
     */
    public function booted(): array
    {
        return $this->booted;
    }
}
