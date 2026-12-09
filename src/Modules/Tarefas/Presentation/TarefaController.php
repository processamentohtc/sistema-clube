<?php

declare(strict_types=1);

namespace Clube\Modules\Tarefas\Presentation;

use Clube\Kernel\Auth\Recados;
use Clube\Kernel\Entrada\Entrada;
use Clube\Kernel\Entrada\Leitor;
use Clube\Kernel\Http\NaoEncontrado;
use Clube\Kernel\Tarefas\Fila;
use Clube\Kernel\Tarefas\RegistroDeTarefas;
use Clube\Kernel\Tarefas\Rotinas;
use Clube\Kernel\Tarefas\TarefaParada;
use Clube\Modules\Tarefas\Application\ResolverTarefa;
use Nyholm\Psr7\Factory\Psr17Factory;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Twig\Environment;

final class TarefaController
{
    private const string LISTA = '/gestao/tarefas';

    public function __construct(
        private readonly Environment $twig,
        private readonly Fila $fila,
        private readonly Rotinas $rotinas,
        private readonly RegistroDeTarefas $registro,
        private readonly ResolverTarefa $resolver,
        private readonly Recados $recados,
        private readonly Psr17Factory $psr17,
    ) {
    }

    public function index(ServerRequestInterface $request): string
    {
        return $this->twig->render('@Tarefas/lista.html.twig', [
            'paradas' => array_map(fn (TarefaParada $t): array => [
                'tarefa' => $t,
                'titulo' => $this->registro->titulo($t->nome),
            ], $this->fila->paradas()),
            'esperando' => $this->fila->contarEsperando(),
            'ultima' => $this->rotinas->ultimaRodada(),
        ]);
    }

    /**
     * @param array<string,string> $vars
     */
    public function repetir(ServerRequestInterface $request, array $vars): ResponseInterface
    {
        $this->encontrar($vars);
        $this->resolver->repetir((int) $vars['id']);

        return $this->voltar('A tarefa vai rodar de novo no próximo minuto.');
    }

    /**
     * @param array<string,string> $vars
     */
    public function pedirDescarte(ServerRequestInterface $request, array $vars): string
    {
        return $this->telaDeDescarte($this->encontrar($vars), []);
    }

    /**
     * @param array<string,string> $vars
     */
    public function descartar(ServerRequestInterface $request, array $vars): string|ResponseInterface
    {
        $tarefa = $this->encontrar($vars);
        $entrada = Entrada::doFormulario($request);

        try {
            $this->resolver->descartar($tarefa->id, $entrada->ler(static fn (Leitor $l): string => $l->justificativa()));
        } catch (\DomainException | \InvalidArgumentException $e) {
            return $this->telaDeDescarte($tarefa, $entrada->valores(), $e->getMessage(), $entrada->erros());
        }

        return $this->voltar('Tarefa descartada.');
    }

    /**
     * @param array<string,mixed> $valores
     * @param array<string,string> $erros
     */
    private function telaDeDescarte(TarefaParada $tarefa, array $valores, ?string $erro = null, array $erros = []): string
    {
        return $this->twig->render('justificar.html.twig', [
            'titulo' => 'Descartar esta tarefa?',
            'explicacao' => $this->registro->titulo($tarefa->nome) . ': isto não será feito. Se for uma rotina, ela volta a rodar na próxima vez.',
            'acao' => self::LISTA . '/' . $tarefa->id . '/descartar',
            'botao' => 'Descartar',
            'voltar' => self::LISTA,
            'valores' => $valores,
            'erro' => $erro,
            'erros' => $erros,
        ]);
    }

    /**
     * @param array<string,string> $vars
     */
    private function encontrar(array $vars): TarefaParada
    {
        return $this->fila->parada((int) $vars['id']) ?? throw new NaoEncontrado('Esta tarefa não está mais parada. Alguém já a resolveu.');
    }

    private function voltar(string $recado): ResponseInterface
    {
        $this->recados->deixar($recado);

        return $this->psr17->createResponse(303)->withHeader('Location', self::LISTA);
    }
}
