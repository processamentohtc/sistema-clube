<?php

declare(strict_types=1);

namespace Clube\Modules\Associados\Presentation;

use Clube\Modules\Associados\Application\AtualizacaoAssociado;
use Clube\Modules\Associados\Application\CadastrarAssociado;
use Clube\Modules\Associados\Application\EditarAssociado;
use Clube\Modules\Associados\Application\ExcluirAssociado;
use Clube\Modules\Associados\Application\NovoAssociado;
use Clube\Modules\Associados\Domain\Associado;
use Clube\Modules\Associados\Domain\AssociadoRepository;
use Clube\Modules\Associados\Domain\CategoriaRepository;
use Clube\Modules\Associados\Domain\SituacaoAssociado;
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
        private readonly Psr17Factory $psr17,
    ) {
    }

    public function index(ServerRequestInterface $request): string
    {
        return $this->twig->render('associados/lista.html.twig', [
            'associados' => $this->associados->todos(),
            'categorias' => $this->mapaCategorias(),
        ]);
    }

    public function novo(ServerRequestInterface $request): string
    {
        return $this->twig->render('associados/form.html.twig', [
            'modo' => 'novo',
            'acao' => '/associados',
            'categorias' => $this->categorias->ativas(),
            'situacoes' => $this->situacoes(),
            'erro' => null,
            'valores' => [],
        ]);
    }

    public function salvar(ServerRequestInterface $request): string|ResponseInterface
    {
        /** @var array<string,mixed> $dados */
        $dados = (array) $request->getParsedBody();

        try {
            $dto = new NovoAssociado(
                nome: trim((string) ($dados['nome'] ?? '')),
                cpf: (string) ($dados['cpf'] ?? ''),
                email: ($dados['email'] ?? '') !== '' ? (string) $dados['email'] : null,
                telefone: ($dados['telefone'] ?? '') !== '' ? (string) $dados['telefone'] : null,
                categoriaId: ($dados['categoria_id'] ?? '') !== '' ? (int) $dados['categoria_id'] : null,
                dependentes: $this->extrairDependentes($dados),
                consentimentoLgpd: ($dados['consentimento'] ?? '') !== '',
            );

            $id = $this->cadastrar->executar($dto);

            return $this->redirecionar('/associados/' . $id);
        } catch (\DomainException | \InvalidArgumentException $e) {
            return $this->twig->render('associados/form.html.twig', [
                'modo' => 'novo',
                'acao' => '/associados',
                'categorias' => $this->categorias->ativas(),
                'situacoes' => $this->situacoes(),
                'erro' => $e->getMessage(),
                'valores' => $dados,
            ]);
        }
    }

    /**
     * @param array<string,string> $vars
     */
    public function ver(ServerRequestInterface $request, array $vars): string|ResponseInterface
    {
        $associado = $this->associados->porId((int) $vars['id']);
        if ($associado === null) {
            return $this->naoEncontrado();
        }

        $categoria = $associado->categoriaId() !== null
            ? $this->categorias->porId($associado->categoriaId())
            : null;

        return $this->twig->render('associados/ficha.html.twig', [
            'a' => $associado,
            'categoria' => $categoria?->nome,
        ]);
    }

    /**
     * @param array<string,string> $vars
     */
    public function editar(ServerRequestInterface $request, array $vars): string|ResponseInterface
    {
        $id = (int) $vars['id'];
        $associado = $this->associados->porId($id);
        if ($associado === null) {
            return $this->naoEncontrado();
        }

        return $this->twig->render('associados/form.html.twig', [
            'modo' => 'editar',
            'acao' => '/associados/' . $id,
            'categorias' => $this->categorias->ativas(),
            'situacoes' => $this->situacoes(),
            'erro' => null,
            'valores' => $this->valoresDe($associado),
        ]);
    }

    /**
     * @param array<string,string> $vars
     */
    public function atualizar(ServerRequestInterface $request, array $vars): string|ResponseInterface
    {
        $id = (int) $vars['id'];
        /** @var array<string,mixed> $dados */
        $dados = (array) $request->getParsedBody();

        try {
            $dto = new AtualizacaoAssociado(
                nome: trim((string) ($dados['nome'] ?? '')),
                cpf: (string) ($dados['cpf'] ?? ''),
                email: ($dados['email'] ?? '') !== '' ? (string) $dados['email'] : null,
                telefone: ($dados['telefone'] ?? '') !== '' ? (string) $dados['telefone'] : null,
                categoriaId: ($dados['categoria_id'] ?? '') !== '' ? (int) $dados['categoria_id'] : null,
                situacao: (string) ($dados['situacao'] ?? SituacaoAssociado::Ativo->value),
                dependentes: $this->extrairDependentes($dados),
            );

            $this->editar->executar($id, $dto);

            return $this->redirecionar('/associados/' . $id);
        } catch (\DomainException | \InvalidArgumentException | \ValueError $e) {
            $dados['dependentes'] = $this->extrairDependentes($dados);

            return $this->twig->render('associados/form.html.twig', [
                'modo' => 'editar',
                'acao' => '/associados/' . $id,
                'categorias' => $this->categorias->ativas(),
                'situacoes' => $this->situacoes(),
                'erro' => $e->getMessage(),
                'valores' => $dados,
            ]);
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
            return $this->naoEncontrado();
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
            'consentimento_lgpd_em' => $associado->consentimentoEm(),
            'dependentes' => $dependentes,
        ];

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
    public function excluir(ServerRequestInterface $request, array $vars): ResponseInterface
    {
        try {
            $this->excluir->executar((int) $vars['id']);
        } catch (\DomainException $e) {
            return $this->naoEncontrado();
        }

        return $this->redirecionar('/associados');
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

    private function naoEncontrado(): ResponseInterface
    {
        $resposta = $this->psr17->createResponse(404)
            ->withHeader('Content-Type', 'text/html; charset=utf-8');
        $resposta->getBody()->write('Associado não encontrado.');

        return $resposta;
    }

    /**
     * @param array<string,mixed> $dados
     * @return list<array{nome:string, parentesco:?string, nascimento:?string}>
     */
    private function extrairDependentes(array $dados): array
    {
        /** @var list<mixed> $nomes */
        $nomes = (array) ($dados['dep_nome'] ?? []);
        /** @var list<mixed> $parentescos */
        $parentescos = (array) ($dados['dep_parentesco'] ?? []);

        $dependentes = [];
        foreach ($nomes as $i => $nome) {
            $nome = trim((string) $nome);
            if ($nome === '') {
                continue;
            }
            $parentesco = trim((string) ($parentescos[$i] ?? ''));
            $dependentes[] = [
                'nome' => $nome,
                'parentesco' => $parentesco !== '' ? $parentesco : null,
                'nascimento' => null,
            ];
        }

        return $dependentes;
    }
}
