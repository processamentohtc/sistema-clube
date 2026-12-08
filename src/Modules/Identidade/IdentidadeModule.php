<?php

declare(strict_types=1);

namespace Clube\Modules\Identidade;

use Clube\Kernel\Auth\ConfirmacaoDeIdentidade;
use Clube\Kernel\Events\EventDispatcher;
use Clube\Kernel\Http\RouteCollector;
use Clube\Kernel\Module\Modulo;
use Clube\Kernel\Support\ItemDeMenu;
use Clube\Kernel\Support\Navegacao;
use Clube\Modules\Identidade\Application\ConfirmacaoPorMeio;
use Clube\Modules\Identidade\Domain\Contas;
use Clube\Modules\Identidade\Domain\Credenciais;
use Clube\Modules\Identidade\Domain\ProtetorDeSenha;
use Clube\Modules\Identidade\Infrastructure\ContasDeDemonstracao;
use Clube\Modules\Identidade\Infrastructure\MeioSenha;
use Clube\Modules\Identidade\Infrastructure\SqlContas;
use Clube\Modules\Identidade\Infrastructure\SqlCredenciais;
use Clube\Modules\Identidade\Presentation\AcessoController;
use Clube\Modules\Identidade\Presentation\ContaController;
use Clube\Modules\Identidade\Presentation\CriarAdministradorCommand;
use Psr\Container\ContainerInterface;

/**
 * Módulo de identidade e acesso: entrar por qualquer meio ligado, sair, confirmar a
 * identidade e cuidar da própria conta. Os contratos, a sessão e o RBAC vivem no
 * núcleo (ADR 0008).
 */
final class IdentidadeModule extends Modulo
{
    public function register(
        RouteCollector $routes,
        EventDispatcher $events,
        ContainerInterface $container,
    ): void {
        $menu = $container->get(Navegacao::class);
        $menu->adicionar(Navegacao::EQUIPE, new ItemDeMenu('Minha conta', '/conta', 'conta', 90));
        $menu->adicionar(Navegacao::PORTAL, new ItemDeMenu('Conta', '/conta', 'conta', 90));

        $routes->get('/entrar', [AcessoController::class, 'mostrar'], [
            'public' => true,
            'auditoria' => ['Login', 'Abriu a tela de login.'],
        ]);
        $routes->post('/entrar', [AcessoController::class, 'entrar'], [
            'public' => true,
            'auditoria' => ['Login', 'Enviou os dados para entrar.'],
        ]);
        $routes->get('/entrar/continuar', [AcessoController::class, 'mostrarEtapa'], [
            'public' => true,
            'auditoria' => ['Login', 'Abriu a etapa seguinte da entrada.'],
        ]);
        $routes->post('/entrar/continuar', [AcessoController::class, 'continuar'], [
            'public' => true,
            'auditoria' => ['Login', 'Enviou a etapa seguinte da entrada.'],
        ]);
        $routes->get('/sair', [AcessoController::class, 'sair'], [
            'public' => true,
            'auditoria' => ['Logout', 'Encerrou a sessão.'],
        ]);

        // Área 'conta': qualquer pessoa que entrou, da equipe ou do portal, sobre si mesma.
        $routes->get('/conta', [ContaController::class, 'mostrar'], [
            'area' => 'conta',
            'auditoria' => ['Consulta', 'Abriu a própria conta.'],
        ]);
        $routes->post('/conta/senha', [ContaController::class, 'trocarSenha'], [
            'area' => 'conta',
            'auditoria' => ['Troca de senha', 'Pediu para trocar a própria senha.'],
        ]);
    }

    public function ligacoes(): array
    {
        return [
            Contas::class => SqlContas::class,
            Credenciais::class => SqlCredenciais::class,
            ProtetorDeSenha::class => MeioSenha::class,
            ConfirmacaoDeIdentidade::class => ConfirmacaoPorMeio::class,
        ];
    }

    public function comandos(): array
    {
        return [CriarAdministradorCommand::class];
    }

    public function demonstracao(): string
    {
        return ContasDeDemonstracao::class;
    }
}
