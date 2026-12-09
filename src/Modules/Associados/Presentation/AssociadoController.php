<?php

declare(strict_types=1);

namespace Clube\Modules\Associados\Presentation;

use Clube\Kernel\Auth\Recados;
use Clube\Kernel\Entrada\Aceito;
use Clube\Kernel\Entrada\Entrada;
use Clube\Kernel\Entrada\Leitor;
use Clube\Kernel\Http\NaoEncontrado;
use Clube\Kernel\Support\DadosPessoais;
use Clube\Modules\Associados\Application\AtualizacaoAssociado;
use Clube\Modules\Associados\Application\CadastrarAssociado;
use Clube\Modules\Associados\Application\EditarAssociado;
use Clube\Modules\Associados\Application\ExcluirAssociado;
use Clube\Modules\Associados\Application\NovoAssociado;
use Clube\Modules\Associados\Domain\Associado;
use Clube\Modules\Associados\Domain\AssociadoRepository;
use Clube\Modules\Associados\Domain\CategoriaRepository;
use Clube\Modules\Associados\Domain\SituacaoAssociado;
use Clube\Shared\Cpf;
use Clube\Shared\Email;
use Clube\Shared\NomeDePessoa;
use Clube\Shared\Telefone;
use Nyholm\Psr7\Factory\Psr17Factory;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Twig\Environment;

final class AssociadoController
{
    public function __construct(
        private readonly Environment $twig,
        private readonly AssociadoRepository $associados,
        private readonly CategoriaRepository $categorias,
        private readonly CadastrarAssociado $cadastrar,
        private readonly EditarAssociado $editar,
        private readonly ExcluirAssociado $excluir,
        private readonly DadosPessoais $dadosPessoais,
        private readonly Recados $recados,
        private readonly Psr17Factory $psr17,
    ) {
    }

    public function index(ServerRequestInterface $request): string
    {
        [$termo, $pagina] = Entrada::daLista($request);
        $situacao = Entrada::filtroDaLista($request, 'situacao', array_column(SituacaoAssociado::cases(), 'value'));

        return $this->twig->render('@Associados/lista.html.twig', [
            'pagina' => $this->associados->procurar($termo, SituacaoAssociado::tryFrom($situacao), $pagina),
            'termo' => $termo,
            'situacao' => $situacao,
            'situacoes' => SituacaoAssociado::cases(),
            'categorias' => $this->mapaCategorias(),
        ]);
    }

    public function novo(ServerRequestInterface $request): string
    {
        return $this->formulario(null, []);
    }

    public function salvar(ServerRequestInterface $request): string|ResponseInterface
    {
        $entrada = Entrada::doFormulario($request);

        try {
            $id = $this->cadastrar->executar($entrada->ler(fn (Leitor $l): NovoAssociado => new NovoAssociado(
                ...$this->campos($l),
                consentimentoLgpd: $l->marcado('consentimento'),
            )));
            $this->recados->deixar('Associado cadastrado.');

            return $this->redirecionar('/associados/' . $id);
        } catch (\DomainException | \InvalidArgumentException $e) {
            return $this->formulario(null, $entrada->valores(), $e->getMessage(), $entrada->erros());
        }
    }

    /**
     * @param array<string,string> $vars
     */
    public function ver(ServerRequestInterface $request, array $vars): string
    {
        $associado = $this->associados->porId((int) $vars['id']);
        if ($associado === null) {
            throw new NaoEncontrado('Não encontramos este associado. Ele pode ter sido excluído.');
        }

        $categoria = $associado->categoriaId() !== null
            ? $this->categorias->porId($associado->categoriaId())
            : null;

        return $this->twig->render('@Associados/ficha.html.twig', [
            'a' => $associado,
            'categoria' => $categoria?->nome,
        ]);
    }

    /**
     * @param array<string,string> $vars
     */
    public function editar(ServerRequestInterface $request, array $vars): string
    {
        $id = (int) $vars['id'];
        $associado = $this->associados->porId($id);
        if ($associado === null) {
            throw new NaoEncontrado('Não encontramos este associado. Ele pode ter sido excluído.');
        }

        return $this->formulario($id, $this->valoresDe($associado));
    }

    /**
     * @param array<string,string> $vars
     */
    public function atualizar(ServerRequestInterface $request, array $vars): string|ResponseInterface
    {
        $id = (int) $vars['id'];
        if ($this->associados->porId($id) === null) {
            throw new NaoEncontrado('Não encontramos este associado. Ele pode ter sido excluído.');
        }
        $entrada = Entrada::doFormulario($request);

        try {
            $this->editar->executar($id, $entrada->ler(fn (Leitor $l): AtualizacaoAssociado => new AtualizacaoAssociado(
                ...$this->campos($l),
                situacao: $l->opcao(
                    'situacao',
                    'Situação',
                    array_column(SituacaoAssociado::cases(), 'value'),
                    SituacaoAssociado::Ativo->value,
                ),
            )));
            $this->recados->deixar('Alterações salvas.');

            return $this->redirecionar('/associados/' . $id);
        } catch (\DomainException | \InvalidArgumentException $e) {
            return $this->formulario($id, $entrada->valores(), $e->getMessage(), $entrada->erros());
        }
    }

    /**
     * Exportação de dados pessoais (LGPD) de um associado, em JSON.
     *
     * @param array<string,string> $vars
     */
    public function exportar(ServerRequestInterface $request, array $vars): ResponseInterface
    {
        $associado = $this->associados->porId((int) $vars['id']);
        if ($associado === null) {
            throw new NaoEncontrado('Não encontramos este associado. Ele pode ter sido excluído.');
        }

        $categoria = $associado->categoriaId() !== null
            ? $this->categorias->porId($associado->categoriaId())
            : null;

        $dependentes = [];
        foreach ($associado->dependentes() as $d) {
            $dependentes[] = ['nome' => $d->nome, 'parentesco' => $d->parentesco];
        }

        $dados = [
            'exportado_em' => (new \DateTimeImmutable('now'))->format(DATE_ATOM),
            'id' => $associado->id(),
            'nome' => $associado->nome(),
            'cpf' => $associado->cpf()->formatado(),
            'email' => $associado->email(),
            'telefone' => $associado->telefone(),
            'categoria' => $categoria?->nome,
            'situacao' => $associado->situacao()->rotulo(),
            'consentimento_lgpd_em' => $associado->consentimentoEm()?->format(DATE_ATOM),
            'dependentes' => $dependentes,
        ] + $this->dadosPessoais->de((int) $associado->id());

        $resposta = $this->psr17->createResponse(200)
            ->withHeader('Content-Type', 'application/json; charset=utf-8')
            ->withHeader('Content-Disposition', 'attachment; filename="associado-' . $associado->id() . '.json"');
        $resposta->getBody()->write(
            (string) json_encode($dados, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
        );

        return $resposta;
    }

    /**
     * @param array<string,string> $vars
     */
    public function confirmarExclusao(ServerRequestInterface $request, array $vars): string
    {
        return $this->telaDeExclusao($this->encontrar($vars), []);
    }

    /**
     * @param array<string,string> $vars
     */
    public function excluir(ServerRequestInterface $request, array $vars): string|ResponseInterface
    {
        $associado = $this->encontrar($vars);
        $entrada = Entrada::doFormulario($request);

        try {
            $this->excluir->executar((int) $vars['id'], $entrada->ler(static fn (Leitor $l): string => $l->justificativa()));
        } catch (\DomainException | \InvalidArgumentException $e) {
            return $this->telaDeExclusao($associado, $entrada->valores(), $e->getMessage(), $entrada->erros());
        }

        $this->recados->deixar('Cadastro de ' . $associado->nome() . ' excluído.');

        return $this->redirecionar('/associados');
    }

    /**
     * @param array<string,mixed> $valores
     * @param array<string,string> $erros
     */
    private function telaDeExclusao(Associado $associado, array $valores, ?string $erro = null, array $erros = []): string
    {
        $endereco = '/associados/' . $associado->id();

        return $this->twig->render('justificar.html.twig', [
            'titulo' => 'Excluir ' . $associado->nome() . '?',
            'explicacao' => 'O associado sai das listas e perde o acesso ao portal. O histórico é preservado.',
            'acao' => $endereco . '/excluir',
            'botao' => 'Excluir associado',
            'voltar' => $endereco,
            'valores' => $valores,
            'erro' => $erro,
            'erros' => $erros,
        ]);
    }

    /**
     * @param array<string,string> $vars
     */
    private function encontrar(array $vars): Associado
    {
        return $this->associados->porId((int) $vars['id'])
            ?? throw new NaoEncontrado('Não encontramos este associado. Ele pode ter sido excluído.');
    }

    /**
     * @return array<int,string>
     */
    private function mapaCategorias(): array
    {
        $mapa = [];
        foreach ($this->categorias->ativas() as $categoria) {
            if ($categoria->id !== null) {
                $mapa[$categoria->id] = $categoria->nome;
            }
        }

        return $mapa;
    }

    /**
     * @return array<string,mixed>
     */
    private function valoresDe(Associado $a): array
    {
        $dependentes = [];
        foreach ($a->dependentes() as $d) {
            $dependentes[] = ['nome' => $d->nome, 'parentesco' => $d->parentesco];
        }

        return [
            'nome' => $a->nome(),
            'cpf' => $a->cpf()->formatado(),
            'email' => $a->email(),
            'telefone' => $a->telefone(),
            'categoria_id' => $a->categoriaId(),
            'situacao' => $a->situacao()->value,
            'dependentes' => $dependentes,
        ];
    }

    /**
     * @return list<array{value:string, rotulo:string}>
     */
    private function situacoes(): array
    {
        return array_map(
            static fn (SituacaoAssociado $s): array => ['value' => $s->value, 'rotulo' => $s->rotulo()],
            SituacaoAssociado::cases(),
        );
    }

    private function redirecionar(string $destino): ResponseInterface
    {
        return $this->psr17->createResponse(302)->withHeader('Location', $destino);
    }

    /**
     * Os campos comuns ao cadastro e à edição.
     *
     * @return array{nome:string, cpf:string, email:?string, telefone:?string, categoriaId:?int,
     *               dependentes:list<array{nome:string, parentesco:?string}>}
     */
    private function campos(Leitor $l): array
    {
        $categorias = array_map('strval', array_keys($this->mapaCategorias()));
        $categoria = $l->opcaoOpcional('categoria_id', 'Categoria', $categorias);

        return [
            'nome' => $l->texto('nome', 'Nome completo', NomeDePessoa::TAMANHO_MAXIMO, new Aceito(
                static fn (string $v): NomeDePessoa => new NomeDePessoa($v)
            )),
            'cpf' => $l->texto('cpf', 'CPF', 20, new Aceito(static fn (string $v): Cpf => new Cpf($v))),
            'email' => $l->textoOpcional('email', 'E-mail', 254, new Aceito(static fn (string $v): Email => new Email($v))),
            'telefone' => $l->textoOpcional('telefone', 'Telefone', 30, new Aceito(
                static fn (string $v): Telefone => new Telefone($v)
            )),
            'categoriaId' => $categoria !== null ? (int) $categoria : null,
            'dependentes' => array_map(
                static fn (array $d): array => [
                    'nome' => $d['nome'],
                    'parentesco' => $d['parentesco'] !== '' ? $d['parentesco'] : null,
                ],
                $l->linhas('dependentes', 'Dependentes', ['nome' => 'dep_nome', 'parentesco' => 'dep_parentesco'], 30),
            ),
        ];
    }

    /**
     * @param array<string,mixed> $valores
     * @param array<string,string> $erros
     */
    private function formulario(?int $id, array $valores, ?string $erro = null, array $erros = []): string
    {
        return $this->twig->render('@Associados/form.html.twig', [
            'modo' => $id === null ? 'novo' : 'editar',
            'acao' => '/associados' . ($id === null ? '' : '/' . $id),
            'categorias' => $this->categorias->ativas(),
            'situacoes' => $this->situacoes(),
            'erro' => $erro,
            'erros' => $erros,
            'valores' => $valores,
        ]);
    }
}
