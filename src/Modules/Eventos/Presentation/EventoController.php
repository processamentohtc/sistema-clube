<?php

declare(strict_types=1);

namespace Clube\Modules\Eventos\Presentation;

use Clube\Modules\Eventos\Application\AtualizacaoEvento;
use Clube\Modules\Eventos\Application\CadastrarEvento;
use Clube\Modules\Eventos\Application\EditarEvento;
use Clube\Modules\Eventos\Application\ExcluirEvento;
use Clube\Modules\Eventos\Application\NovoEvento;
use Clube\Modules\Eventos\Domain\Evento;
use Clube\Modules\Eventos\Domain\EventoRepository;
use Clube\Modules\Eventos\Domain\SituacaoEvento;
use Nyholm\Psr7\Factory\Psr17Factory;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Twig\Environment;

/**
 * Gestão interna de eventos (área operacional, permissões 'eventos.*').
 */
final class EventoController
{
    public function __construct(
        private readonly Environment $twig,
        private readonly EventoRepository $eventos,
        private readonly CadastrarEvento $cadastrar,
        private readonly EditarEvento $editar,
        private readonly ExcluirEvento $excluir,
        private readonly Psr17Factory $psr17,
    ) {
    }

    public function index(ServerRequestInterface $request): string
    {
        return $this->twig->render('eventos/lista.html.twig', [
            'eventos' => $this->eventos->todos(),
        ]);
    }

    public function novo(ServerRequestInterface $request): string
    {
        return $this->twig->render('eventos/form.html.twig', [
            'modo' => 'novo',
            'acao' => '/gestao/eventos',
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
            $id = $this->cadastrar->executar($this->novoDto($dados));

            return $this->redirecionar('/gestao/eventos/' . $id);
        } catch (\DomainException | \InvalidArgumentException | \ValueError $e) {
            return $this->twig->render('eventos/form.html.twig', [
                'modo' => 'novo',
                'acao' => '/gestao/eventos',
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
        $evento = $this->eventos->porId((int) $vars['id']);
        if ($evento === null) {
            return $this->naoEncontrado();
        }

        return $this->twig->render('eventos/ficha.html.twig', ['e' => $evento]);
    }

    /**
     * @param array<string,string> $vars
     */
    public function editar(ServerRequestInterface $request, array $vars): string|ResponseInterface
    {
        $id = (int) $vars['id'];
        $evento = $this->eventos->porId($id);
        if ($evento === null) {
            return $this->naoEncontrado();
        }

        return $this->twig->render('eventos/form.html.twig', [
            'modo' => 'editar',
            'acao' => '/gestao/eventos/' . $id,
            'situacoes' => $this->situacoes(),
            'erro' => null,
            'valores' => $this->valoresDe($evento),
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
            $dto = new AtualizacaoEvento(
                titulo: trim((string) ($dados['titulo'] ?? '')),
                inicioEm: (string) ($dados['inicio_em'] ?? ''),
                taxaAssociado: (string) ($dados['taxa_associado'] ?? ''),
                taxaConvidado: (string) ($dados['taxa_convidado'] ?? ''),
                descricao: (string) ($dados['descricao'] ?? ''),
                local: (string) ($dados['local'] ?? ''),
                inscricoesAte: (string) ($dados['inscricoes_ate'] ?? ''),
                vagas: $this->vagas($dados),
                situacao: (string) ($dados['situacao'] ?? SituacaoEvento::Rascunho->value),
            );

            $this->editar->executar($id, $dto);

            return $this->redirecionar('/gestao/eventos/' . $id);
        } catch (\DomainException | \InvalidArgumentException | \ValueError $e) {
            return $this->twig->render('eventos/form.html.twig', [
                'modo' => 'editar',
                'acao' => '/gestao/eventos/' . $id,
                'situacoes' => $this->situacoes(),
                'erro' => $e->getMessage(),
                'valores' => $dados,
            ]);
        }
    }

    /**
     * @param array<string,string> $vars
     */
    public function excluir(ServerRequestInterface $request, array $vars): ResponseInterface
    {
        try {
            $this->excluir->executar((int) $vars['id']);
        } catch (\DomainException) {
            return $this->naoEncontrado();
        }

        return $this->redirecionar('/gestao/eventos');
    }

    /**
     * @param array<string,mixed> $dados
     */
    private function novoDto(array $dados): NovoEvento
    {
        return new NovoEvento(
            titulo: trim((string) ($dados['titulo'] ?? '')),
            inicioEm: (string) ($dados['inicio_em'] ?? ''),
            taxaAssociado: (string) ($dados['taxa_associado'] ?? ''),
            taxaConvidado: (string) ($dados['taxa_convidado'] ?? ''),
            descricao: (string) ($dados['descricao'] ?? ''),
            local: (string) ($dados['local'] ?? ''),
            inscricoesAte: (string) ($dados['inscricoes_ate'] ?? ''),
            vagas: $this->vagas($dados),
            situacao: (string) ($dados['situacao'] ?? SituacaoEvento::Rascunho->value),
        );
    }

    /**
     * @param array<string,mixed> $dados
     */
    private function vagas(array $dados): ?int
    {
        $bruto = trim((string) ($dados['vagas'] ?? ''));

        return $bruto === '' ? null : (int) $bruto;
    }

    /**
     * @return array<string,mixed>
     */
    private function valoresDe(Evento $e): array
    {
        return [
            'titulo' => $e->titulo(),
            'inicio_em' => $e->inicioEm()->format('Y-m-d\TH:i'),
            'inscricoes_ate' => $e->inscricoesAte()?->format('Y-m-d\TH:i') ?? '',
            'local' => $e->local() ?? '',
            'vagas' => $e->vagas(),
            'taxa_associado' => $e->taxaAssociado()->emReais(),
            'taxa_convidado' => $e->taxaConvidado()->emReais(),
            'descricao' => $e->descricao() ?? '',
            'situacao' => $e->situacao()->value,
        ];
    }

    /**
     * @return list<array{value:string, rotulo:string}>
     */
    private function situacoes(): array
    {
        return array_map(
            static fn (SituacaoEvento $s): array => ['value' => $s->value, 'rotulo' => $s->rotulo()],
            SituacaoEvento::cases(),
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
        $resposta->getBody()->write('Evento não encontrado.');

        return $resposta;
    }
}
