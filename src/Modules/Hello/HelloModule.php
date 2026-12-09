<?php

declare(strict_types=1);

namespace Clube\Modules\Hello;

use Clube\Kernel\Config\Config;
use Clube\Kernel\Events\EventDispatcher;
use Clube\Kernel\Http\RouteCollector;
use Clube\Kernel\Module\Modulo;
use Clube\Modules\Hello\Presentation\HelloController;
use Psr\Container\ContainerInterface;

/**
 * Módulo de exemplo ("olá mundo") — prova que o núcleo carrega um módulo,
 * registra rotas e as serve. Serve de modelo para os módulos reais
 * (Associados etc.). Remover da config/modulos.php desativa sem quebrar nada.
 */
final class HelloModule extends Modulo
{
    public function register(
        RouteCollector $routes,
        EventDispatcher $events,
        ContainerInterface $container,
    ): void {
        if (!in_array($container->get(Config::class)->get('app.env'), ['local', 'testing'], true)) {
            return; // um exemplo não tem o que fazer no sistema de verdade
        }

        // Páginas públicas abertas (sem login) — ver doc 10 §0.
        $routes->get('/hello/{nome}', [HelloController::class, 'index'], [
            'public' => true,
            'auditoria' => ['Acesso', 'Abriu a página de exemplo.'],
        ]);
    }
}
