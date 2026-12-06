<?php

declare(strict_types=1);

namespace Clube\Kernel;

use Clube\Kernel\Audit\AuditSubscriber;
use Clube\Kernel\Config\Config;
use Clube\Kernel\Container\ContainerFactory;
use Clube\Kernel\Events\EventDispatcher;
use Clube\Kernel\Module\ModuleManager;
use Dotenv\Dotenv;
use Psr\Container\ContainerInterface;

/**
 * Ponto central de inicialização.
 *
 * Fluxo: carrega ambiente (.env) -> configuração -> container ->
 * ouvintes do núcleo (auditoria) -> módulos (bounded contexts).
 */
final class Application
{
    private function __construct(
        public readonly string $basePath,
        private readonly ContainerInterface $container,
    ) {
    }

    public static function bootstrap(string $basePath): self
    {
        if (is_file($basePath . '/.env')) {
            Dotenv::createImmutable($basePath)->safeLoad();
        }

        $config = Config::fromDirectory($basePath . '/config', $basePath);
        $container = ContainerFactory::create($config);

        $app = new self($basePath, $container);
        $app->registerCoreListeners();
        $app->registerModules($config);

        return $app;
    }

    /**
     * Auditoria é transversal e obrigatória: nasce ligada no núcleo,
     * assinando os eventos — nenhum módulo precisa "lembrar" de auditar.
     */
    private function registerCoreListeners(): void
    {
        $events = $this->container->get(EventDispatcher::class);
        $this->container->get(AuditSubscriber::class)->subscribe($events);
    }

    private function registerModules(Config $config): void
    {
        $manager = $this->container->get(ModuleManager::class);
        foreach ((array) $config->get('app.modules', []) as $moduleClass) {
            $manager->register((string) $moduleClass);
        }
    }

    public function get(string $id): mixed
    {
        return $this->container->get($id);
    }

    public function container(): ContainerInterface
    {
        return $this->container;
    }
}
