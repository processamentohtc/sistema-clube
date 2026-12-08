<?php

declare(strict_types=1);

namespace Clube\Modules\Setores;

use Clube\Kernel\Events\EventDispatcher;
use Clube\Kernel\Http\RouteCollector;
use Clube\Kernel\Module\Modulo;
use Clube\Kernel\Rbac\Permissao;
use Clube\Kernel\Support\ItemDeMenu;
use Clube\Kernel\Support\Navegacao;
use Clube\Modules\Setores\Domain\SetorRepository;
use Clube\Modules\Setores\Infrastructure\SqlSetorRepository;
use Clube\Modules\Setores\Presentation\SetorController;
use Psr\Container\ContainerInterface;

/**
 * Os setores do clube (Secretaria, Portaria, Bar...). Cadastro interno, só para quem tem
 * as permissões 'setores.*'. Os avisos e as mensagens internas vão usá-los (ADR 0017).
 */
final class SetoresModule extends Modulo
{
    public function register(
        RouteCollector $routes,
        EventDispatcher $events,
        ContainerInterface $container,
    ): void {
        $container->get(Navegacao::class)
            ->adicionar(Navegacao::EQUIPE, new ItemDeMenu('Setores', '/gestao/setores', 'setores', 70, 'setores.ver'));

        $routes->get('/gestao/setores', [SetorController::class, 'index'], [
            'permission' => 'setores.ver',
            'auditoria' => ['Consulta', 'Consultou a lista de setores.'],
        ]);
        $routes->get('/gestao/setores/novo', [SetorController::class, 'novo'], [
            'permission' => 'setores.editar',
            'auditoria' => ['Cadastro', 'Abriu o formulário de novo setor.'],
        ]);
        $routes->post('/gestao/setores', [SetorController::class, 'salvar'], [
            'permission' => 'setores.editar',
            'auditoria' => ['Cadastro', 'Enviou o cadastro de um setor.'],
        ]);
        $routes->get('/gestao/setores/{id:\d+}', [SetorController::class, 'editar'], [
            'permission' => 'setores.editar',
            'auditoria' => ['Edição', 'Abriu a edição de um setor.', 'Setor'],
        ]);
        $routes->post('/gestao/setores/{id:\d+}', [SetorController::class, 'salvar'], [
            'permission' => 'setores.editar',
            'auditoria' => ['Edição', 'Enviou a alteração de um setor.', 'Setor'],
        ]);
        $routes->post('/gestao/setores/{id:\d+}/excluir', [SetorController::class, 'excluir'], [
            'permission' => 'setores.excluir',
            'auditoria' => ['Exclusão', 'Pediu para excluir um setor.', 'Setor'],
        ]);
    }

    public function ligacoes(): array
    {
        return [SetorRepository::class => SqlSetorRepository::class];
    }

    /**
     * Privado por padrão: ao nascer, só o administrador usa. Para já conceder a um papel,
     * acrescente [Papel::Secretaria] no fim da permissão.
     */
    public function permissoes(): array
    {
        return [
            new Permissao('setores.ver', 'Ver setores'),
            new Permissao('setores.editar', 'Cadastrar e editar setores'),
            new Permissao('setores.excluir', 'Excluir setores'),
        ];
    }
}
