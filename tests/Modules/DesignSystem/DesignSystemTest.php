<?php

declare(strict_types=1);

namespace Clube\Tests\Modules\DesignSystem;

use Clube\Kernel\Config\Config;
use Clube\Kernel\Container\ContainerFactory;
use Clube\Kernel\Http\RouteCollector;
use Clube\Kernel\Module\ModuleManager;
use Clube\Modules\DesignSystem\DesignSystemModule;
use Clube\Tests\BancoDeTeste;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

final class DesignSystemTest extends TestCase
{
    #[TestWith(['local', 1])]
    #[TestWith(['testing', 1])]
    #[TestWith(['production', 0])]
    #[TestWith(['homologacao', 0])]
    public function testSoExisteEmDesenvolvimento(string $ambiente, int $rotas): void
    {
        $container = ContainerFactory::create(new Config([
            'app' => ['env' => $ambiente],
            'database' => BancoDeTeste::vazio(),
            'auditoria' => BancoDeTeste::vazio(),
        ], dirname(__DIR__, 3)));
        $container->get(ModuleManager::class)->register(DesignSystemModule::class);

        self::assertCount($rotas, $container->get(RouteCollector::class)->all());
    }
}
