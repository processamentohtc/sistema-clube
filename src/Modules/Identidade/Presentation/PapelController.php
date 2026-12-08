<?php

declare(strict_types=1);

namespace Clube\Modules\Identidade\Presentation;

use Clube\Kernel\Auth\Recados;
use Clube\Kernel\Entrada\Entrada;
use Clube\Kernel\Entrada\Leitor;
use Clube\Kernel\Http\NaoEncontrado;
use Clube\Kernel\Module\Catalogo;
use Clube\Kernel\Rbac\Papel;
use Clube\Modules\Identidade\Application\Autoridade;
use Clube\Modules\Identidade\Application\SalvarPapel;
use Clube\Modules\Identidade\Domain\PapelDeAcesso;
use Clube\Modules\Identidade\Domain\PapelRepository;
use Nyholm\Psr7\Factory\Psr17Factory;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Twig\Environment;

/**
 * Os papéis e o que cada um permite. As permissões vêm dos módulos instalados.
 */
final class PapelController
{
    public function __construct(
        private readonly Environment $twig,
        private readonly PapelRepository $papeis,
        private readonly Catalogo $catalogo,
        private readonly Autoridade $autoridade,
        private readonly SalvarPapel $salvar,
        private readonly Recados $recados,
        private readonly Psr17Factory $psr17,
    ) {
    }

    public function index(ServerRequestInterface $request): string
    {
        return $this->twig->render('@Identidade/papeis.html.twig', [
            'linhas' => array_map(fn (PapelDeAcesso $papel): array => [
                'papel' => $papel,
                'pessoas' => $this->papeis->emUsoPor((int) $papel->id),
            ], $this->papeis->todos()),
        ]);
    }

    public function novo(ServerRequestInterface $request): string
    {
        return $this->formulario($request, null, ['permissoes' => []]);
    }

    /**
     * @param array<string,string> $vars
     */
    public function editar(ServerRequestInterface $request, array $vars): string
    {
        $papel = $this->encontrar($vars);

        return $this->formulario($request, $papel, [
            'nome' => $papel->nome,
            'descricao' => $papel->descricao,
            'permissoes' => $papel->permissoes,
        ]);
    }

    /**
     * @param array<string,string> $vars
     */
    public function salvar(ServerRequestInterface $request, array $vars = []): string|ResponseInterface
    {
        $papel = isset($vars['id']) ? $this->encontrar($vars) : null;
        $oferecidas = array_merge(...array_column($this->grupos($this->ator($request)), 'nomes'));
        $entrada = Entrada::doFormulario($request);

        try {
            $this->salvar->executar($this->ator($request), $papel?->id, ...$entrada->ler(static fn (Leitor $l): array => [
                $l->texto('nome', 'Nome', PapelDeAcesso::NOME_MAXIMO),
                $l->textoOpcional('descricao', 'Para quem é', PapelDeAcesso::DESCRICAO_MAXIMA),
                $l->marcados('permissoes', 'Permissões', $oferecidas),
            ]));
        } catch (\DomainException | \InvalidArgumentException $e) {
            return $this->formulario($request, $papel, $entrada->valores(), $e->getMessage(), $entrada->erros());
        }

        return $this->voltarALista('Papel salvo.');
    }

    /**
     * @param array<string,string> $vars
     */
    public function excluir(ServerRequestInterface $request, array $vars): string|ResponseInterface
    {
        $papel = $this->encontrar($vars);

        try {
            $this->salvar->excluir($this->ator($request), (int) $papel->id);
        } catch (\DomainException $e) {
            return $this->formulario($request, $papel, [
                'nome' => $papel->nome,
                'descricao' => $papel->descricao,
                'permissoes' => $papel->permissoes,
            ], $e->getMessage());
        }

        return $this->voltarALista('Papel excluído.');
    }

    /**
     * @param array<string,mixed> $valores
     * @param array<string,string> $erros
     */
    private function formulario(
        ServerRequestInterface $request,
        ?PapelDeAcesso $papel,
        array $valores,
        ?string $erro = null,
        array $erros = [],
    ): string {
        return $this->twig->render('@Identidade/papel_formulario.html.twig', [
            'papel' => $papel,
            'do_sistema' => $papel !== null && Papel::tryFrom($papel->nome) !== null,
            'grupos' => $this->grupos($this->ator($request)),
            'valores' => $valores,
            'erro' => $erro,
            'erros' => $erros,
        ]);
    }

    /**
     * As permissões que esta pessoa pode conceder, por módulo.
     *
     * @return list<array{titulo:string, opcoes:list<array{valor:string, rotulo:string}>, nomes:list<string>}>
     */
    private function grupos(int $atorId): array
    {
        $grupos = [];
        foreach ($this->catalogo->instalados() as $modulo) {
            $opcoes = [];
            foreach ($modulo->permissoes() as $permissao) {
                if ($this->autoridade->cobre($atorId, [$permissao->nome])) {
                    $opcoes[] = ['valor' => $permissao->nome, 'rotulo' => $permissao->descricao];
                }
            }
            if ($opcoes !== []) {
                $grupos[] = ['titulo' => $modulo->titulo(), 'opcoes' => $opcoes, 'nomes' => array_column($opcoes, 'valor')];
            }
        }

        return $grupos;
    }

    /**
     * @param array<string,string> $vars
     */
    private function encontrar(array $vars): PapelDeAcesso
    {
        return $this->papeis->porId((int) $vars['id']) ?? throw new NaoEncontrado('Não encontramos este papel.');
    }

    private function ator(ServerRequestInterface $request): int
    {
        /** @var array{id:int} $usuario a rota exige login */
        $usuario = $request->getAttribute('user');

        return $usuario['id'];
    }

    private function voltarALista(string $recado): ResponseInterface
    {
        $this->recados->deixar($recado);

        return $this->psr17->createResponse(303)->withHeader('Location', '/gestao/papeis');
    }
}
