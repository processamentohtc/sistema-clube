<?php

declare(strict_types=1);

namespace Clube\Modules\Associados\Presentation;

use Clube\Modules\Associados\Application\CadastrarAssociado;
use Clube\Modules\Associados\Application\NovoAssociado;
use Clube\Modules\Associados\Domain\AssociadoRepository;
use Clube\Modules\Associados\Domain\CategoriaRepository;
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
            'categorias' => $this->categorias->ativas(),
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
            );

            $id = $this->cadastrar->executar($dto);

            return $this->psr17->createResponse(302)->withHeader('Location', '/associados/' . $id);
        } catch (\DomainException | \InvalidArgumentException $e) {
            return $this->twig->render('associados/form.html.twig', [
                'categorias' => $this->categorias->ativas(),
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
            $resposta = $this->psr17->createResponse(404)
                ->withHeader('Content-Type', 'text/html; charset=utf-8');
            $resposta->getBody()->write('Associado não encontrado.');

            return $resposta;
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
