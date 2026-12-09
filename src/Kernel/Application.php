<?php

declare(strict_types=1);

namespace Clube\Kernel;

use Clube\Kernel\Audit\AuditSubscriber;
use Clube\Kernel\Audit\TarefaDeConferir;
use Clube\Kernel\Audit\TarefaDeDescartar;
use Clube\Kernel\Config\Config;
use Clube\Kernel\Container\ContainerFactory;
use Clube\Kernel\Events\EventDispatcher;
use Clube\Kernel\Module\ModuleManager;
use Clube\Kernel\Tarefas\RegistroDeTarefas;
use Dotenv\Dotenv;
use Psr\Container\ContainerInterface;

/**
 * Ponto central de inicialização.
 *
 * Fluxo: carrega ambiente (.env) -> configuração -> fuso -> container ->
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

        // Prazos e horários são digitados na hora do clube; "agora" precisa ser lido
        // no mesmo fuso, qualquer que seja o do servidor. Fuso inválido falha aqui.
        $fuso = new \DateTimeZone((string) $config->get('app.timezone', 'America/Sao_Paulo'));
        date_default_timezone_set($fuso->getName());

        $container = ContainerFactory::create($config);

        $app = new self($basePath, $container);
        $app->registerCoreListeners();
        $app->registerCoreTasks();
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

    private function registerCoreTasks(): void
    {
        $tarefas = $this->container->get(RegistroDeTarefas::class);
        $tarefas->registrar('auditoria.conferir', TarefaDeConferir::class, cadaMinutos: 24 * 60);
        $tarefas->registrar('auditoria.descartar', TarefaDeDescartar::class, cadaMinutos: 30 * 24 * 60);
    }

    private function registerModules(Config $config): void
    {
        $manager = $this->container->get(ModuleManager::class);
        foreach ((array) $config->get('modulos', []) as $moduleClass) {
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
