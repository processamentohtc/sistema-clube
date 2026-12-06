<?php

declare(strict_types=1);

namespace Clube\Kernel\Module;

use Clube\Kernel\Events\EventDispatcher;
use Clube\Kernel\Http\RouteCollector;
use Psr\Container\ContainerInterface;

/**
 * Contrato de um módulo (bounded context) plugável.
 *
 * Ao registrar, o módulo declara suas rotas, ouvintes de evento e (no futuro)
 * permissões e itens de menu. O núcleo nunca conhece o módulo pelo nome:
 * remover o módulo da configuração o desativa sem afetar nada mais.
 */
interface ModuleInterface
{
    public function name(): string;

    public function register(
        RouteCollector $routes,
        EventDispatcher $events,
        ContainerInterface $container,
    ): void;
}
