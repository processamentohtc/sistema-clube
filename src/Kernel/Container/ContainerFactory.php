<?php

declare(strict_types=1);

namespace Clube\Kernel\Container;

use Clube\Kernel\Config\Config;
use Clube\Kernel\Events\EventDispatcher;
use Clube\Kernel\Module\Catalogo;
use DI\ContainerBuilder;

use function DI\factory;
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
        $catalogo = new Catalogo($config);
        $builder = new ContainerBuilder();
        $builder->useAutowiring(true);

        $builder->addDefinitions([
            Config::class => $config,
            Catalogo::class => $catalogo,

            // O dispatcher é também o provedor de ouvintes (PSR-14).
            EventDispatcherInterface::class => get(EventDispatcher::class),
            ListenerProviderInterface::class => get(EventDispatcher::class),
        ]);

        // As bibliotecas escolhidas (log, templates).
        $builder->addDefinitions(require $config->basePath . '/config/container.php');

        // Cada módulo instalado diz quem cumpre os contratos dele.
        $donos = [];
        foreach ($catalogo->instalados() as $modulo) {
            $definicoes = [];
            foreach ($modulo->ligacoes() as $contrato => $quem) {
                if (isset($donos[$contrato])) {
                    throw new \LogicException("{$contrato} é ligado por {$donos[$contrato]} e por {$modulo->nome()}.");
                }
                $donos[$contrato] = $modulo->nome();
                $definicoes[$contrato] = is_string($quem) ? get($quem) : factory($quem);
            }
            $builder->addDefinitions($definicoes);
        }

        return $builder->build();
    }
}
