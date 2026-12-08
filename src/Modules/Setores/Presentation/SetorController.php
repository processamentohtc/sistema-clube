<?php

declare(strict_types=1);

namespace Clube\Modules\Setores\Presentation;

use Clube\Kernel\Auth\Recados;
use Clube\Kernel\Entrada\Entrada;
use Clube\Kernel\Entrada\Leitor;
use Clube\Kernel\Http\NaoEncontrado;
use Clube\Modules\Setores\Application\ExcluirSetor;
use Clube\Modules\Setores\Application\SalvarSetor;
use Clube\Modules\Setores\Domain\Setor;
use Clube\Modules\Setores\Domain\SetorRepository;
use Nyholm\Psr7\Factory\Psr17Factory;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Twig\Environment;

final class SetorController
{
    public function __construct(
        private readonly Environment $twig,
        private readonly SetorRepository $setores,
        private readonly SalvarSetor $salvar,
        private readonly ExcluirSetor $excluir,
        private readonly Recados $recados,
        private readonly Psr17Factory $psr17,
    ) {
    }

    public function index(ServerRequestInterface $request): string
    {
        [$termo, $pagina] = Entrada::daLista($request);

        return $this->twig->render('@Setores/lista.html.twig', [
            'pagina' => $this->setores->procurar($termo, $pagina),
            'termo' => $termo,
        ]);
    }

    public function novo(ServerRequestInterface $request): string
    {
        return $this->formulario(null, []);
    }

    /**
     * @param array<string,string> $vars
     */
    public function editar(ServerRequestInterface $request, array $vars): string
    {
        $setor = $this->encontrar($vars);

        return $this->formulario($setor->id(), ['nome' => $setor->nome()]);
    }

    /**
     * Cadastra ou, com id no endereço, altera.
     *
     * @param array<string,string> $vars
     */
    public function salvar(ServerRequestInterface $request, array $vars = []): string|ResponseInterface
    {
        $id = isset($vars['id']) ? $this->encontrar($vars)->id() : null;
        $entrada = Entrada::doFormulario($request);

        try {
            $this->salvar->executar($id, $entrada->ler(
                static fn (Leitor $l): string => $l->texto('nome', 'Nome', Setor::NOME_MAXIMO)
            ));
        } catch (\DomainException | \InvalidArgumentException $e) {
            return $this->formulario($id, $entrada->valores(), $e->getMessage(), $entrada->erros());
        }

        return $this->voltarALista('Setor salvo.');
    }

    /**
     * @param array<string,string> $vars
     */
    public function excluir(ServerRequestInterface $request, array $vars): ResponseInterface
    {
        $this->excluir->executar((int) $this->encontrar($vars)->id());

        return $this->voltarALista('Setor excluído.');
    }

    /**
     * @param array<string,string> $vars
     */
    private function encontrar(array $vars): Setor
    {
        return $this->setores->porId((int) $vars['id'])
            ?? throw new NaoEncontrado('Não encontramos este setor. Ele pode ter sido excluído.');
    }

    /**
     * @param array<string,mixed> $valores
     * @param array<string,string> $erros
     */
    private function formulario(?int $id, array $valores, ?string $erro = null, array $erros = []): string
    {
        return $this->twig->render('@Setores/formulario.html.twig', [
            'id' => $id,
            'valores' => $valores,
            'erro' => $erro,
            'erros' => $erros,
        ]);
    }

    private function voltarALista(string $recado): ResponseInterface
    {
        $this->recados->deixar($recado);

        return $this->psr17->createResponse(303)->withHeader('Location', '/gestao/setores');
    }
}
