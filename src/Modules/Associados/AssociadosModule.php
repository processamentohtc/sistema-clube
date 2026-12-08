<?php

declare(strict_types=1);

namespace Clube\Modules\Associados;

use Clube\Kernel\Events\EventDispatcher;
use Clube\Kernel\Http\RouteCollector;
use Clube\Kernel\Module\Modulo;
use Clube\Kernel\Rbac\Papel;
use Clube\Kernel\Rbac\Permissao;
use Clube\Kernel\Support\ItemDeMenu;
use Clube\Kernel\Support\Navegacao;
use Clube\Modules\Associados\Domain\AssociadoRepository;
use Clube\Modules\Associados\Domain\CategoriaRepository;
use Clube\Modules\Associados\Infrastructure\AssociadoDeDemonstracao;
use Clube\Modules\Associados\Infrastructure\SqlAssociadoRepository;
use Clube\Modules\Associados\Infrastructure\SqlCategoriaRepository;
use Clube\Modules\Associados\Presentation\AssociadoController;
use Psr\Container\ContainerInterface;

/**
 * Módulo Associados: cadastro central do clube. Todas as rotas são privadas,
 * com permissões declaradas (namespace 'associados.*') — ver doc 08.
 */
final class AssociadosModule extends Modulo
{
    public function register(
        RouteCollector $routes,
        EventDispatcher $events,
        ContainerInterface $container,
    ): void {
        $menu = $container->get(Navegacao::class);
        $menu->adicionar(Navegacao::EQUIPE, new ItemDeMenu('Associados', '/associados', 'associados', 10, 'associados.ver'));

        $routes->get('/associados', [AssociadoController::class, 'index'], [
            'permission' => 'associados.ver',
            'auditoria' => ['Consulta de dados pessoais', 'Consultou a lista de associados.'],
        ]);
        $routes->get('/associados/novo', [AssociadoController::class, 'novo'], [
            'permission' => 'associados.criar',
            'auditoria' => ['Cadastro', 'Abriu o formulário de novo associado.'],
        ]);
        $routes->post('/associados', [AssociadoController::class, 'salvar'], [
            'permission' => 'associados.criar',
            'auditoria' => ['Cadastro', 'Enviou o cadastro de um associado.'],
        ]);
        $routes->get('/associados/{id:\d+}', [AssociadoController::class, 'ver'], [
            'permission' => 'associados.ver',
            'auditoria' => ['Consulta de dados pessoais', 'Consultou a ficha de um associado.', 'Associado'],
        ]);
        $routes->get('/associados/{id:\d+}/exportar', [AssociadoController::class, 'exportar'], [
            'permission' => 'associados.ver',
            'auditoria' => ['Exportação de dados pessoais', 'Exportou os dados de um associado.', 'Associado'],
        ]);
        $routes->get('/associados/{id:\d+}/editar', [AssociadoController::class, 'editar'], [
            'permission' => 'associados.editar',
            'auditoria' => ['Consulta de dados pessoais', 'Abriu a edição de um associado.', 'Associado'],
        ]);
        $routes->post('/associados/{id:\d+}', [AssociadoController::class, 'atualizar'], [
            'permission' => 'associados.editar',
            'auditoria' => ['Edição', 'Enviou a alteração de um associado.', 'Associado'],
        ]);
        $routes->get('/associados/{id:\d+}/excluir', [AssociadoController::class, 'confirmarExclusao'], [
            'permission' => 'associados.excluir',
            'auditoria' => ['Exclusão', 'Abriu a exclusão de um associado.', 'Associado'],
        ]);
        $routes->post('/associados/{id:\d+}/excluir', [AssociadoController::class, 'excluir'], [
            'permission' => 'associados.excluir',
            'auditoria' => ['Exclusão', 'Pediu para excluir um associado.', 'Associado'],
        ]);
    }

    public function ligacoes(): array
    {
        return [
            AssociadoRepository::class => SqlAssociadoRepository::class,
            CategoriaRepository::class => SqlCategoriaRepository::class,
        ];
    }

    public function permissoes(): array
    {
        return [
            new Permissao('associados.ver', 'Ver associados', [Papel::Secretaria, Papel::Integracao]),
            new Permissao('associados.criar', 'Cadastrar associados', [Papel::Secretaria]),
            new Permissao('associados.editar', 'Editar associados', [Papel::Secretaria]),
            new Permissao('associados.excluir', 'Excluir associados', [Papel::Secretaria]),
        ];
    }

    public function demonstracao(): string
    {
        return AssociadoDeDemonstracao::class;
    }
}
