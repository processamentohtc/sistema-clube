<?php

declare(strict_types=1);

namespace Clube\Modules\Identidade\Presentation;

use Clube\Kernel\Auth\ConfirmacaoDeIdentidade;
use Clube\Kernel\Auth\MeiosDeAutenticacao;
use Clube\Kernel\Auth\Recados;
use Clube\Kernel\Correio\Correio;
use Clube\Kernel\Entrada\Aceito;
use Clube\Kernel\Entrada\Entrada;
use Clube\Kernel\Entrada\Leitor;
use Clube\Kernel\Http\NaoEncontrado;
use Clube\Modules\Associados\Domain\AssociadoRepository;
use Clube\Modules\Identidade\Application\Autoridade;
use Clube\Modules\Identidade\Application\CriarAcessoDoAssociado;
use Clube\Modules\Identidade\Application\GerarLinkDeSenha;
use Clube\Modules\Identidade\Application\MudarAdministrador;
use Clube\Modules\Identidade\Application\MudarSituacaoDaConta;
use Clube\Modules\Identidade\Application\SalvarUsuario;
use Clube\Modules\Identidade\Domain\PapelDeAcesso;
use Clube\Modules\Identidade\Domain\PapelRepository;
use Clube\Modules\Identidade\Domain\Usuario;
use Clube\Modules\Identidade\Domain\UsuarioRepository;
use Clube\Shared\Email;
use Clube\Shared\NomeDePessoa;
use Nyholm\Psr7\Factory\Psr17Factory;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Twig\Environment;

/**
 * Administração das contas. As telas só mostram o que faz sentido; quem decide se pode é
 * sempre o caso de uso (ADR 0019).
 */
final class UsuarioController
{
    public function __construct(
        private readonly Environment $twig,
        private readonly UsuarioRepository $usuarios,
        private readonly PapelRepository $papeis,
        private readonly AssociadoRepository $associados,
        private readonly Autoridade $autoridade,
        private readonly SalvarUsuario $salvar,
        private readonly CriarAcessoDoAssociado $criarAcesso,
        private readonly MudarAdministrador $mudarAdministrador,
        private readonly MudarSituacaoDaConta $mudarSituacao,
        private readonly GerarLinkDeSenha $gerarLink,
        private readonly MeiosDeAutenticacao $meios,
        private readonly ConfirmacaoDeIdentidade $confirmacao,
        private readonly Correio $correio,
        private readonly Recados $recados,
        private readonly Psr17Factory $psr17,
    ) {
    }

    public function index(ServerRequestInterface $request): string
    {
        [$termo, $pagina] = Entrada::daLista($request);

        return $this->twig->render('@Identidade/usuarios.html.twig', [
            'pagina' => $this->usuarios->procurar($termo, $pagina),
            'termo' => $termo,
        ]);
    }

    /**
     * @param array<string,string> $vars
     */
    public function ver(ServerRequestInterface $request, array $vars): string
    {
        return $this->ficha($request, $this->encontrar($vars), null);
    }

    public function novo(ServerRequestInterface $request): string
    {
        return $this->formulario($request, null, ['papeis' => []]);
    }

    /**
     * @param array<string,string> $vars
     */
    public function editar(ServerRequestInterface $request, array $vars): string
    {
        $usuario = $this->encontrar($vars);

        return $this->formulario($request, $usuario, [
            'nome' => $usuario->nome,
            'email' => $usuario->email,
            'papeis' => array_map(strval(...), $usuario->papeis),
        ]);
    }

    /**
     * Cria uma conta da equipe ou, com id no endereço, altera qualquer conta.
     *
     * @param array<string,string> $vars
     */
    public function salvar(ServerRequestInterface $request, array $vars = []): string|ResponseInterface
    {
        $usuario = isset($vars['id']) ? $this->encontrar($vars) : null;
        $oferecidos = array_map(
            static fn (PapelDeAcesso $papel): string => (string) $papel->id,
            $this->autoridade->papeisQuePodeDar($this->ator($request)),
        );
        $entrada = Entrada::doFormulario($request);

        try {
            [$nome, $email, $papeis] = $entrada->ler(static fn (Leitor $l): array => [
                $l->texto('nome', 'Nome', NomeDePessoa::TAMANHO_MAXIMO, new Aceito(static fn (string $v): NomeDePessoa => new NomeDePessoa($v))),
                $l->texto('email', 'E-mail', 254, new Aceito(static fn (string $v): Email => new Email($v))),
                $l->marcados('papeis', 'Papéis', $oferecidos),
            ]);
            $id = $this->salvar->executar($this->ator($request), $usuario?->id, $nome, $email, array_map('intval', $papeis));
        } catch (\DomainException | \InvalidArgumentException $e) {
            return $this->formulario($request, $usuario, $entrada->valores(), $e->getMessage(), $entrada->erros());
        }
        $this->recados->deixar($usuario === null ? 'Conta criada. Agora envie o link para a pessoa criar a senha.' : 'Alterações salvas.');

        return $this->irPara('/gestao/usuarios/' . $id);
    }

    /**
     * @param array<string,string> $vars
     */
    public function mudarSituacao(ServerRequestInterface $request, array $vars): string|ResponseInterface
    {
        $usuario = $this->encontrar($vars);

        try {
            $situacao = $this->escolha($request, 'situacao', ['ativa', 'desativada']);
            $this->mudarSituacao->executar($this->ator($request), (int) $usuario->id, $situacao === 'ativa');
        } catch (\DomainException | \InvalidArgumentException $e) {
            return $this->ficha($request, $usuario, $e->getMessage());
        }
        $this->recados->deixar($situacao === 'ativa' ? 'Conta reativada.' : 'Conta desativada.');

        return $this->irPara('/gestao/usuarios/' . $usuario->id);
    }

    /**
     * @param array<string,string> $vars
     */
    public function link(ServerRequestInterface $request, array $vars): string
    {
        return $this->telaDoLink($request, $this->encontrar($vars));
    }

    /**
     * Envia por e-mail ou mostra o link na própria resposta: ele não é guardado e não pode ser
     * visto de novo.
     *
     * @param array<string,string> $vars
     */
    public function gerarLink(ServerRequestInterface $request, array $vars): string|ResponseInterface
    {
        $usuario = $this->encontrar($vars);
        $ator = $this->ator($request);

        try {
            $prova = $usuario->administrador ? $this->lerProva($request, $ator) : [];
            $entrega = Entrada::doFormulario($request)->ler(static fn (Leitor $l): string => $l->opcao('entrega', 'Entrega', ['email', 'eu'], 'eu'));
            if ($entrega === 'email' && $this->correio->ligado()) {
                $this->gerarLink->porEmail($ator, (int) $usuario->id, $prova);
                $this->recados->deixar('O link foi para o e-mail de ' . $usuario->nome . '. Deve chegar em poucos minutos.');

                return $this->irPara('/gestao/usuarios/' . $usuario->id);
            }
            $codigo = $this->gerarLink->executar($ator, (int) $usuario->id, $prova);
        } catch (\DomainException | \InvalidArgumentException $e) {
            return $this->telaDoLink($request, $usuario, $e->getMessage());
        }

        return $this->twig->render('@Identidade/usuario_link_pronto.html.twig', [
            'u' => $usuario,
            'endereco' => '/senha/' . $codigo,
            'horas' => GerarLinkDeSenha::HORAS,
        ]);
    }

    /**
     * @param array<string,string> $vars
     */
    public function administrador(ServerRequestInterface $request, array $vars): string
    {
        return $this->telaDoAdministrador($request, $this->encontrar($vars));
    }

    /**
     * @param array<string,string> $vars
     */
    public function mudarAdministrador(ServerRequestInterface $request, array $vars): string|ResponseInterface
    {
        $usuario = $this->encontrar($vars);
        $ator = $this->ator($request);

        try {
            $acesso = $this->escolha($request, 'acesso', ['total', 'comum']);
            $this->mudarAdministrador->executar($ator, (int) $usuario->id, $acesso === 'total', $this->lerProva($request, $ator));
        } catch (\DomainException | \InvalidArgumentException $e) {
            return $this->telaDoAdministrador($request, $usuario, $e->getMessage());
        }
        $this->recados->deixar($acesso === 'total' ? 'Agora esta pessoa é administradora.' : 'Esta pessoa não é mais administradora.');

        return $this->irPara('/gestao/usuarios/' . $usuario->id);
    }

    /**
     * Acesso de um associado ao portal. Se já existe, mostra a conta.
     *
     * @param array<string,string> $vars
     */
    public function doAssociado(ServerRequestInterface $request, array $vars): string|ResponseInterface
    {
        $associado = $this->associados->porId((int) $vars['id']) ?? throw new NaoEncontrado('Não encontramos este associado.');
        $usuario = $this->usuarios->doAssociado((int) $vars['id']);
        if ($usuario !== null) {
            return $this->irPara('/gestao/usuarios/' . $usuario->id);
        }

        return $this->telaDoAssociado((int) $vars['id'], $associado->nome(), ['email' => $associado->email()]);
    }

    /**
     * @param array<string,string> $vars
     */
    public function criarDoAssociado(ServerRequestInterface $request, array $vars): string|ResponseInterface
    {
        $associado = $this->associados->porId((int) $vars['id']) ?? throw new NaoEncontrado('Não encontramos este associado.');
        $entrada = Entrada::doFormulario($request);

        try {
            $id = $this->criarAcesso->executar((int) $vars['id'], $entrada->ler(
                static fn (Leitor $l): string => $l->texto('email', 'E-mail', 254, new Aceito(static fn (string $v): Email => new Email($v)))
            ));
        } catch (\DomainException | \InvalidArgumentException $e) {
            return $this->telaDoAssociado((int) $vars['id'], $associado->nome(), $entrada->valores(), $e->getMessage(), $entrada->erros());
        }
        $this->recados->deixar('Acesso criado. Agora envie o link para a pessoa criar a senha.');

        return $this->irPara('/gestao/usuarios/' . $id);
    }

    private function ficha(ServerRequestInterface $request, Usuario $usuario, ?string $erro): string
    {
        $nomes = [];
        foreach ($usuario->papeis as $papel) {
            $nomes[] = $this->papeis->porId($papel)?->nome;
        }

        return $this->twig->render('@Identidade/usuario.html.twig', [
            'u' => $usuario,
            'papeis' => array_filter($nomes),
            'pode_entrar' => $this->meios->daPessoa((int) $usuario->id) !== [],
            'sou_eu' => $usuario->id === $this->ator($request),
            'sou_administrador' => $this->autoridade->ehAdministrador($this->ator($request)),
            'erro' => $erro,
        ]);
    }

    /**
     * @param array<string,mixed> $valores
     * @param array<string,string> $erros
     */
    private function formulario(
        ServerRequestInterface $request,
        ?Usuario $usuario,
        array $valores,
        ?string $erro = null,
        array $erros = [],
    ): string {
        return $this->twig->render('@Identidade/usuario_formulario.html.twig', [
            'u' => $usuario,
            'papeis' => $this->autoridade->papeisQuePodeDar($this->ator($request)),
            'valores' => $valores,
            'erro' => $erro,
            'erros' => $erros,
        ]);
    }

    private function telaDoLink(ServerRequestInterface $request, Usuario $usuario, ?string $erro = null): string
    {
        return $this->twig->render('@Identidade/usuario_link.html.twig', [
            'u' => $usuario,
            'horas' => GerarLinkDeSenha::HORAS,
            'por_email' => $this->correio->ligado(),
            'meio' => $usuario->administrador ? $this->confirmacao->meioPara($this->ator($request)) : null,
            'erro' => $erro,
        ]);
    }

    private function telaDoAdministrador(ServerRequestInterface $request, Usuario $usuario, ?string $erro = null): string
    {
        return $this->twig->render('@Identidade/usuario_administrador.html.twig', [
            'u' => $usuario,
            'meio' => $this->confirmacao->meioPara($this->ator($request)),
            'erro' => $erro,
        ]);
    }

    /**
     * @param array<string,mixed> $valores
     * @param array<string,string> $erros
     */
    private function telaDoAssociado(int $id, string $nome, array $valores, ?string $erro = null, array $erros = []): string
    {
        return $this->twig->render('@Identidade/acesso_do_associado.html.twig', [
            'id' => $id,
            'nome' => $nome,
            'valores' => $valores,
            'erro' => $erro,
            'erros' => $erros,
        ]);
    }

    /**
     * Sem uma escolha clara, nada acontece: o vazio não pode valer como "desativar".
     *
     * @param list<string> $opcoes
     */
    private function escolha(ServerRequestInterface $request, string $campo, array $opcoes): string
    {
        return Entrada::doFormulario($request)->ler(static fn (Leitor $l): ?string => $l->opcaoOpcional($campo, 'Escolha', $opcoes))
            ?? throw new \DomainException('Não foi possível entender o pedido. Volte à tela anterior e tente novamente.');
    }

    /**
     * O que a pessoa que está agindo digitou para provar que é ela.
     *
     * @return array<string,string>
     */
    private function lerProva(ServerRequestInterface $request, int $atorId): array
    {
        $meio = $this->confirmacao->meioPara($atorId);

        return $meio === null
            ? []
            : Entrada::doFormulario($request)->ler(static fn (Leitor $l): array => $meio->ler($l, true));
    }

    /**
     * @param array<string,string> $vars
     */
    private function encontrar(array $vars): Usuario
    {
        return $this->usuarios->porId((int) $vars['id']) ?? throw new NaoEncontrado('Não encontramos esta conta.');
    }

    private function ator(ServerRequestInterface $request): int
    {
        /** @var array{id:int} $usuario a rota exige login */
        $usuario = $request->getAttribute('user');

        return $usuario['id'];
    }

    private function irPara(string $endereco): ResponseInterface
    {
        return $this->psr17->createResponse(303)->withHeader('Location', $endereco);
    }
}
