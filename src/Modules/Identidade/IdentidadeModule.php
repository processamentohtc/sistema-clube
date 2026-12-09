<?php

declare(strict_types=1);

namespace Clube\Modules\Identidade;

use Clube\Kernel\Ambiente\ConferenciaDoAmbiente;
use Clube\Kernel\Auth\ConfirmacaoDeIdentidade;
use Clube\Kernel\Correio\Correio;
use Clube\Kernel\Events\EventDispatcher;
use Clube\Kernel\Http\RouteCollector;
use Clube\Kernel\Module\Modulo;
use Clube\Kernel\Rbac\Permissao;
use Clube\Kernel\Support\DadosPessoais;
use Clube\Kernel\Support\ItemDeMenu;
use Clube\Kernel\Support\Navegacao;
use Clube\Kernel\Tarefas\RegistroDeTarefas;
use Clube\Modules\Associados\Domain\AssociadoExcluido;
use Clube\Modules\Identidade\Application\AvisarDonoDaConta;
use Clube\Modules\Identidade\Application\ConfirmacaoPorMeio;
use Clube\Modules\Identidade\Application\EnviarLinkDeSenha;
use Clube\Modules\Identidade\Application\MudarSituacaoDaConta;
use Clube\Modules\Identidade\Domain\AdministradorMudou;
use Clube\Modules\Identidade\Domain\Contas;
use Clube\Modules\Identidade\Domain\Credenciais;
use Clube\Modules\Identidade\Domain\LinkDeSenhaGerado;
use Clube\Modules\Identidade\Domain\LinksDeSenha;
use Clube\Modules\Identidade\Domain\PapelRepository;
use Clube\Modules\Identidade\Domain\ProtetorDeSenha;
use Clube\Modules\Identidade\Domain\SenhaAlterada;
use Clube\Modules\Identidade\Domain\SenhaCriadaPorLink;
use Clube\Modules\Identidade\Domain\UsuarioAlterado;
use Clube\Modules\Identidade\Domain\UsuarioRepository;
use Clube\Modules\Identidade\Infrastructure\ContasDeDemonstracao;
use Clube\Modules\Identidade\Infrastructure\MeioSenha;
use Clube\Modules\Identidade\Infrastructure\SqlContas;
use Clube\Modules\Identidade\Infrastructure\SqlCredenciais;
use Clube\Modules\Identidade\Infrastructure\SqlLinksDeSenha;
use Clube\Modules\Identidade\Infrastructure\SqlPapelRepository;
use Clube\Modules\Identidade\Infrastructure\SqlUsuarioRepository;
use Clube\Modules\Identidade\Infrastructure\VerificacaoDeContas;
use Clube\Modules\Identidade\Presentation\AcessoController;
use Clube\Modules\Identidade\Presentation\ContaController;
use Clube\Modules\Identidade\Presentation\CriarAdministradorCommand;
use Clube\Modules\Identidade\Presentation\EsqueciSenhaController;
use Clube\Modules\Identidade\Presentation\PapelController;
use Clube\Modules\Identidade\Presentation\SenhaPorLinkController;
use Clube\Modules\Identidade\Presentation\UsuarioController;
use Psr\Container\ContainerInterface;

/**
 * Módulo de identidade e acesso: entrar por qualquer meio ligado, sair, confirmar a
 * identidade, cuidar da própria conta e administrar as contas e os papéis. Os contratos, a sessão e o RBAC vivem no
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
        $menu->adicionar(Navegacao::EQUIPE, new ItemDeMenu('Usuários', '/gestao/usuarios', 'equipe', 75, 'identidade.ver'));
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
        $routes->get('/sessao', [ContaController::class, 'continuar'], [
            'area' => 'conta',
            'auditoria' => ['Acesso', 'Continuou a sessão que ia terminar.'],
        ]);
        $routes->post('/conta/senha', [ContaController::class, 'trocarSenha'], [
            'area' => 'conta',
            'auditoria' => ['Troca de senha', 'Pediu para trocar a própria senha.'],
        ]);

        // Contas da equipe e dos associados.
        $routes->get('/gestao/usuarios', [UsuarioController::class, 'index'], [
            'permission' => 'identidade.ver',
            'auditoria' => ['Consulta de dados pessoais', 'Consultou a lista de usuários.'],
        ]);
        $routes->get('/gestao/usuarios/novo', [UsuarioController::class, 'novo'], [
            'permission' => 'identidade.editar',
            'auditoria' => ['Cadastro', 'Abriu o formulário de novo usuário.'],
        ]);
        $routes->post('/gestao/usuarios', [UsuarioController::class, 'salvar'], [
            'permission' => 'identidade.editar',
            'auditoria' => ['Cadastro', 'Enviou o cadastro de um usuário.'],
        ]);
        $routes->get('/gestao/usuarios/{id:\d+}', [UsuarioController::class, 'ver'], [
            'permission' => 'identidade.ver',
            'auditoria' => ['Consulta de dados pessoais', 'Consultou a conta de um usuário.', 'Usuário'],
        ]);
        $routes->get('/gestao/usuarios/{id:\d+}/editar', [UsuarioController::class, 'editar'], [
            'permission' => 'identidade.editar',
            'auditoria' => ['Edição', 'Abriu a edição de um usuário.', 'Usuário'],
        ]);
        $routes->post('/gestao/usuarios/{id:\d+}', [UsuarioController::class, 'salvar'], [
            'permission' => 'identidade.editar',
            'auditoria' => ['Edição', 'Enviou a alteração de um usuário.', 'Usuário'],
        ]);
        $routes->post('/gestao/usuarios/{id:\d+}/situacao', [UsuarioController::class, 'mudarSituacao'], [
            'permission' => 'identidade.editar',
            'auditoria' => ['Situação da conta', 'Pediu para desativar ou reativar uma conta.', 'Usuário'],
        ]);
        $routes->get('/gestao/usuarios/{id:\d+}/link', [UsuarioController::class, 'link'], [
            'permission' => 'identidade.editar',
            'auditoria' => ['Link de senha', 'Abriu a tela do link de senha de um usuário.', 'Usuário'],
        ]);
        $routes->post('/gestao/usuarios/{id:\d+}/link', [UsuarioController::class, 'gerarLink'], [
            'permission' => 'identidade.editar',
            'auditoria' => ['Link de senha', 'Pediu um link para um usuário criar a senha.', 'Usuário'],
        ]);
        $routes->get('/gestao/usuarios/{id:\d+}/administrador', [UsuarioController::class, 'administrador'], [
            'permission' => 'identidade.papeis',
            'auditoria' => ['Administrador', 'Abriu a tela que dá ou tira o acesso de administrador.', 'Usuário'],
        ]);
        $routes->post('/gestao/usuarios/{id:\d+}/administrador', [UsuarioController::class, 'mudarAdministrador'], [
            'permission' => 'identidade.papeis',
            'auditoria' => ['Administrador', 'Pediu para mudar quem é administrador.', 'Usuário'],
        ]);
        $routes->get('/gestao/associados/{id:\d+}/acesso', [UsuarioController::class, 'doAssociado'], [
            'permission' => 'identidade.editar',
            'auditoria' => ['Acesso ao portal', 'Abriu o acesso de um associado ao portal.', 'Associado'],
        ]);
        $routes->post('/gestao/associados/{id:\d+}/acesso', [UsuarioController::class, 'criarDoAssociado'], [
            'permission' => 'identidade.editar',
            'auditoria' => ['Acesso ao portal', 'Pediu para dar a um associado acesso ao portal.', 'Associado'],
        ]);

        // O que cada papel permite.
        $routes->get('/gestao/papeis', [PapelController::class, 'index'], [
            'permission' => 'identidade.papeis',
            'auditoria' => ['Consulta', 'Consultou os papéis.'],
        ]);
        $routes->get('/gestao/papeis/novo', [PapelController::class, 'novo'], [
            'permission' => 'identidade.papeis',
            'auditoria' => ['Cadastro', 'Abriu o formulário de novo papel.'],
        ]);
        $routes->post('/gestao/papeis', [PapelController::class, 'salvar'], [
            'permission' => 'identidade.papeis',
            'auditoria' => ['Cadastro', 'Enviou o cadastro de um papel.'],
        ]);
        $routes->get('/gestao/papeis/{id:\d+}', [PapelController::class, 'editar'], [
            'permission' => 'identidade.papeis',
            'auditoria' => ['Edição', 'Abriu a edição de um papel.', 'Papel'],
        ]);
        $routes->post('/gestao/papeis/{id:\d+}', [PapelController::class, 'salvar'], [
            'permission' => 'identidade.papeis',
            'auditoria' => ['Edição', 'Enviou a alteração de um papel.', 'Papel'],
        ]);
        $routes->post('/gestao/papeis/{id:\d+}/excluir', [PapelController::class, 'excluir'], [
            'permission' => 'identidade.papeis',
            'auditoria' => ['Exclusão', 'Pediu para excluir um papel.', 'Papel'],
        ]);

        // A pessoa cria a própria senha pelo link que recebeu. O endereço é o segredo.
        $routes->get('/senha/{chave:[a-f0-9]{64}}', [SenhaPorLinkController::class, 'abrir'], [
            'public' => true,
            'endereco_secreto' => true,
            'auditoria' => ['Link de senha', 'Abriu um link para criar a senha.'],
        ]);
        $routes->post('/senha/{chave:[a-f0-9]{64}}', [SenhaPorLinkController::class, 'criar'], [
            'public' => true,
            'endereco_secreto' => true,
            'auditoria' => ['Link de senha', 'Enviou uma senha nova pelo link.'],
        ]);
        $routes->get('/senha-criada', [SenhaPorLinkController::class, 'criada'], [
            'public' => true,
            'auditoria' => ['Link de senha', 'Viu a confirmação de senha criada.'],
        ]);

        $this->registrarCorreio($routes, $events, $container);
        $container->get(ConferenciaDoAmbiente::class)->registrar(static fn (): array => $container->get(VerificacaoDeContas::class)->todas());
        $container->get(DadosPessoais::class)->registrar('acesso_ao_portal', static function (int $associadoId) use ($container): ?array {
            $conta = $container->get(UsuarioRepository::class)->doAssociado($associadoId);

            return $conta === null ? null : ['email_para_entrar' => $conta->email, 'ativo' => $conta->ativo];
        });

        // Associado excluído não continua entrando no portal.
        $events->listen(
            AssociadoExcluido::class,
            static function (AssociadoExcluido $fato) use ($container): void {
                $container->get(MudarSituacaoDaConta::class)->associadoExcluido($fato->associadoId);
            },
        );
    }

    /**
     * O que depende de e-mail só existe se houver por onde enviar.
     */
    private function registrarCorreio(RouteCollector $routes, EventDispatcher $events, ContainerInterface $container): void
    {
        $tarefas = $container->get(RegistroDeTarefas::class);
        $tarefas->registrar(EnviarLinkDeSenha::NOME, EnviarLinkDeSenha::class);
        $tarefas->registrar(AvisarDonoDaConta::NOME, AvisarDonoDaConta::class);
        if (!$container->get(Correio::class)->ligado()) {
            return;
        }

        foreach ([LinkDeSenhaGerado::class, SenhaAlterada::class, SenhaCriadaPorLink::class, UsuarioAlterado::class, AdministradorMudou::class] as $fato) {
            $events->listen(
                $fato,
                static fn (LinkDeSenhaGerado|SenhaAlterada|SenhaCriadaPorLink|UsuarioAlterado|AdministradorMudou $f) => $container->get(AvisarDonoDaConta::class)->ao($f),
            );
        }

        $routes->get('/esqueci', [EsqueciSenhaController::class, 'mostrar'], [
            'public' => true,
            'auditoria' => ['Senha esquecida', 'Abriu a tela de quem esqueceu a senha.'],
        ]);
        $routes->post('/esqueci', [EsqueciSenhaController::class, 'enviar'], [
            'public' => true,
            'auditoria' => ['Senha esquecida', 'Pediu para criar uma senha nova.'],
        ]);
        $routes->get('/esqueci/enviado', [EsqueciSenhaController::class, 'enviado'], [
            'public' => true,
            'auditoria' => ['Senha esquecida', 'Viu a confirmação do pedido de senha nova.'],
        ]);
    }

    public function titulo(): string
    {
        return 'Usuários e papéis';
    }

    public function ligacoes(): array
    {
        return [
            Contas::class => SqlContas::class,
            Credenciais::class => SqlCredenciais::class,
            ProtetorDeSenha::class => MeioSenha::class,
            ConfirmacaoDeIdentidade::class => ConfirmacaoPorMeio::class,
            UsuarioRepository::class => SqlUsuarioRepository::class,
            PapelRepository::class => SqlPapelRepository::class,
            LinksDeSenha::class => SqlLinksDeSenha::class,
        ];
    }

    /**
     * Nascem só com o administrador. Quem as recebe nunca passa do que já pode (ADR 0019).
     */
    public function permissoes(): array
    {
        return [
            new Permissao('identidade.ver', 'Ver usuários'),
            new Permissao('identidade.editar', 'Criar, editar e desativar usuários'),
            new Permissao('identidade.papeis', 'Definir o que cada papel permite'),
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
