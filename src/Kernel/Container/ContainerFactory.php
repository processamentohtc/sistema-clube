<?php

declare(strict_types=1);

namespace Clube\Kernel\Container;

use Clube\Kernel\Config\Config;
use Clube\Kernel\Events\EventDispatcher;
use DI\ContainerBuilder;

use function DI\get;

use Psr\Container\ContainerInterface;
use Psr\EventDispatcher\EventDispatcherInterface;
use Psr\EventDispatcher\ListenerProviderInterface;

/**
 * Monta o container de injeção de dependência (PSR-11, via PHP-DI).
 *
 * O PHP-DI resolve classes concretas por autowiring e as mantém como
 * instância única (escopo "shared") — é assim que obtemos "singletons"
 * de forma correta, gerenciados e testáveis, sem estado global estático.
 */
final class ContainerFactory
{
    public static function create(Config $config): ContainerInterface
    {
        $builder = new ContainerBuilder();
        $builder->useAutowiring(true);

        $builder->addDefinitions([
            Config::class => $config,

            // O dispatcher é também o provedor de ouvintes (PSR-14).
            EventDispatcherInterface::class => get(EventDispatcher::class),
            ListenerProviderInterface::class => get(EventDispatcher::class),
        ]);

        // Definições de infraestrutura escolhidas pela aplicação (log, templates).
        $infra = require $config->basePath . '/config/container.php';
        $builder->addDefinitions($infra);

        return $builder->build();
    }
}
