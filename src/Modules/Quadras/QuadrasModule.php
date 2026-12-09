<?php

declare(strict_types=1);

namespace Clube\Modules\Quadras;

use Clube\Kernel\Events\EventDispatcher;
use Clube\Kernel\Http\RouteCollector;
use Clube\Kernel\Module\Modulo;
use Clube\Kernel\Rbac\Permissao;
use Clube\Kernel\Support\ItemDeMenu;
use Clube\Kernel\Support\Navegacao;
use Clube\Modules\Quadras\Domain\QuadraRepository;
use Clube\Modules\Quadras\Infrastructure\QuadraDeDemonstracao;
use Clube\Modules\Quadras\Infrastructure\SqlQuadraRepository;
use Clube\Modules\Quadras\Presentation\QuadraController;
use Psr\Container\ContainerInterface;

/**
 * Quadras: cadastro interno, só para quem tem as permissões 'quadras.*'.
 */
final class QuadrasModule extends Modulo
{
    public function register(
        RouteCollector $routes,
        EventDispatcher $events,
        ContainerInterface $container,
    ): void {
        $container->get(Navegacao::class)
            ->adicionar(Navegacao::EQUIPE, new ItemDeMenu('Quadras', '/gestao/quadras', 'local', 50, 'quadras.ver'));

        $routes->get('/gestao/quadras', [QuadraController::class, 'index'], [
            'permission' => 'quadras.ver',
            'auditoria' => ['Consulta', 'Consultou a lista de quadras.'],
        ]);
        $routes->get('/gestao/quadras/nova', [QuadraController::class, 'novo'], [
            'permission' => 'quadras.editar',
            'auditoria' => ['Cadastro', 'Abriu o formulário de nova quadra.'],
        ]);
        $routes->post('/gestao/quadras', [QuadraController::class, 'salvar'], [
            'permission' => 'quadras.editar',
            'auditoria' => ['Cadastro', 'Enviou o cadastro de uma quadra.'],
        ]);
        $routes->get('/gestao/quadras/{id:\d+}', [QuadraController::class, 'editar'], [
            'permission' => 'quadras.editar',
            'auditoria' => ['Edição', 'Abriu a edição de uma quadra.', 'Quadra'],
        ]);
        $routes->post('/gestao/quadras/{id:\d+}', [QuadraController::class, 'salvar'], [
            'permission' => 'quadras.editar',
            'auditoria' => ['Edição', 'Enviou a alteração de uma quadra.', 'Quadra'],
        ]);
        $routes->post('/gestao/quadras/{id:\d+}/excluir', [QuadraController::class, 'excluir'], [
            'permission' => 'quadras.excluir',
            'auditoria' => ['Exclusão', 'Pediu para excluir uma quadra.', 'Quadra'],
        ]);
    }

    public function titulo(): string
    {
        return 'Quadras';
    }

    public function ligacoes(): array
    {
        return [QuadraRepository::class => SqlQuadraRepository::class];
    }

    /**
     * Privado por padrão: ao nascer, só o administrador usa. Para já conceder a um papel,
     * acrescente [Papel::Secretaria] no fim da permissão.
     */
    public function permissoes(): array
    {
        return [
            new Permissao('quadras.ver', 'Ver quadras'),
            new Permissao('quadras.editar', 'Cadastrar e editar quadras'),
            new Permissao('quadras.excluir', 'Excluir quadras'),
        ];
    }

    public function demonstracao(): string
    {
        return QuadraDeDemonstracao::class;
    }
}
