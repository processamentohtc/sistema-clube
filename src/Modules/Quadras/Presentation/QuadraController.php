<?php

declare(strict_types=1);

namespace Clube\Modules\Quadras\Presentation;

use Clube\Kernel\Auth\Recados;
use Clube\Kernel\Entrada\Aceito;
use Clube\Kernel\Entrada\Entrada;
use Clube\Kernel\Entrada\Leitor;
use Clube\Kernel\Http\NaoEncontrado;
use Clube\Modules\Quadras\Application\DadosDaQuadra;
use Clube\Modules\Quadras\Application\ExcluirQuadra;
use Clube\Modules\Quadras\Application\SalvarQuadra;
use Clube\Modules\Quadras\Domain\HoraDoDia;
use Clube\Modules\Quadras\Domain\Quadra;
use Clube\Modules\Quadras\Domain\QuadraRepository;
use Nyholm\Psr7\Factory\Psr17Factory;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Twig\Environment;

final class QuadraController
{
    public function __construct(
        private readonly Environment $twig,
        private readonly QuadraRepository $quadras,
        private readonly SalvarQuadra $salvar,
        private readonly ExcluirQuadra $excluir,
        private readonly Recados $recados,
        private readonly Psr17Factory $psr17,
    ) {
    }

    public function index(ServerRequestInterface $request): string
    {
        [$termo, $pagina] = Entrada::daLista($request);

        return $this->twig->render('@Quadras/lista.html.twig', [
            'pagina' => $this->quadras->procurar($termo, $pagina),
            'termo' => $termo,
        ]);
    }

    public function novo(ServerRequestInterface $request): string
    {
        return $this->formulario(null, ['abre' => '7h', 'fecha' => '22h', 'duracao' => '60', 'aceita_reservas' => true]);
    }

    /**
     * @param array<string,string> $vars
     */
    public function editar(ServerRequestInterface $request, array $vars): string
    {
        $quadra = $this->encontrar($vars);

        return $this->formulario($quadra->id(), [
            'nome' => $quadra->nome(),
            'descricao' => $quadra->descricao(),
            'abre' => $quadra->abre()->rotulo(),
            'fecha' => $quadra->fecha()->rotulo(),
            'duracao' => (string) $quadra->duracao(),
            'aceita_reservas' => $quadra->aceitaReservas(),
        ]);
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
            $this->salvar->executar($id, $entrada->ler(static fn (Leitor $l): DadosDaQuadra => new DadosDaQuadra(
                nome: $l->texto('nome', 'Nome', Quadra::NOME_MAXIMO),
                abre: $l->texto('abre', 'Abre às', 10, new Aceito(HoraDoDia::deTexto(...))),
                fecha: $l->texto('fecha', 'Fecha às', 10, new Aceito(HoraDoDia::deTexto(...))),
                duracao: (int) $l->opcao('duracao', 'Cada reserva', self::duracoes(), '60'),
                aceitaReservas: $l->marcado('aceita_reservas'),
                descricao: $l->textoOpcional('descricao', 'Descrição', Quadra::DESCRICAO_MAXIMA),
            )));
        } catch (\DomainException | \InvalidArgumentException $e) {
            return $this->formulario($id, $entrada->valores(), $e->getMessage(), $entrada->erros());
        }

        return $this->voltarALista('Alterações salvas.');
    }

    /**
     * @param array<string,string> $vars
     */
    public function excluir(ServerRequestInterface $request, array $vars): ResponseInterface
    {
        $this->excluir->executar((int) $this->encontrar($vars)->id());

        return $this->voltarALista('Exclusão feita.');
    }

    /**
     * @param array<string,string> $vars
     */
    private function encontrar(array $vars): Quadra
    {
        return $this->quadras->porId((int) $vars['id'])
            ?? throw new NaoEncontrado('Não encontramos esta quadra. Ela pode ter sido excluída.');
    }

    /**
     * @param array<string,mixed> $valores
     * @param array<string,string> $erros
     */
    private function formulario(?int $id, array $valores, ?string $erro = null, array $erros = []): string
    {
        return $this->twig->render('@Quadras/formulario.html.twig', [
            'id' => $id,
            'duracoes' => array_map(static fn (int $m): array => ['valor' => (string) $m, 'rotulo' => Quadra::duracaoPorExtenso($m)], Quadra::DURACOES),
            'valores' => $valores,
            'erro' => $erro,
            'erros' => $erros,
        ]);
    }

    /**
     * @return list<string>
     */
    private static function duracoes(): array
    {
        return array_map('strval', Quadra::DURACOES);
    }

    private function voltarALista(string $recado): ResponseInterface
    {
        $this->recados->deixar($recado);

        return $this->psr17->createResponse(303)->withHeader('Location', '/gestao/quadras');
    }
}
