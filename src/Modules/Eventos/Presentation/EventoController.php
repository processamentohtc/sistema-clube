<?php

declare(strict_types=1);

namespace Clube\Modules\Eventos\Presentation;

use Clube\Kernel\Auth\Recados;
use Clube\Kernel\Entrada\Aceito;
use Clube\Kernel\Entrada\Entrada;
use Clube\Kernel\Entrada\Leitor;
use Clube\Kernel\Http\NaoEncontrado;
use Clube\Modules\Eventos\Application\AtualizacaoEvento;
use Clube\Modules\Eventos\Application\CadastrarEvento;
use Clube\Modules\Eventos\Application\CancelarEvento;
use Clube\Modules\Eventos\Application\EditarEvento;
use Clube\Modules\Eventos\Application\EntradaEvento;
use Clube\Modules\Eventos\Application\ExcluirEvento;
use Clube\Modules\Eventos\Application\NovoEvento;
use Clube\Modules\Eventos\Application\PublicarEvento;
use Clube\Modules\Eventos\Domain\Evento;
use Clube\Modules\Eventos\Domain\EventoRepository;
use Clube\Modules\Eventos\Domain\PeriodoDeEventos;
use Clube\Modules\Eventos\Domain\SituacaoEvento;
use Clube\Shared\Dinheiro;
use Nyholm\Psr7\Factory\Psr17Factory;
use Psr\Clock\ClockInterface;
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
        private readonly CancelarEvento $cancelar,
        private readonly PublicarEvento $publicar,
        private readonly Recados $recados,
        private readonly ClockInterface $relogio,
        private readonly Psr17Factory $psr17,
    ) {
    }

    public function index(ServerRequestInterface $request): string
    {
        [$termo, $pagina] = Entrada::daLista($request);
        $quando = Entrada::filtroDaLista($request, 'quando', [PeriodoDeEventos::Anteriores->value]);
        $agora = $this->relogio->now();
        // Quem procura pelo nome não sabe se o evento já passou.
        $periodo = $termo !== '' ? PeriodoDeEventos::Todos : (PeriodoDeEventos::tryFrom($quando) ?? PeriodoDeEventos::Proximos);

        return $this->twig->render('@Eventos/lista.html.twig', [
            'pagina' => $this->eventos->procurar($termo, $periodo, $agora, $pagina),
            'termo' => $termo,
            'quando' => $quando,
            'agora' => $agora,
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
            $id = $this->cadastrar->executar($entrada->ler(static fn (Leitor $l): NovoEvento => new NovoEvento(
                ...self::campos($l)
            )));
            $this->recados->deixar('Evento criado.');

            return $this->redirecionar('/gestao/eventos/' . $id);
        } catch (\DomainException | \InvalidArgumentException $e) {
            return $this->formulario(null, $entrada->valores(), $e->getMessage(), $entrada->erros());
        }
    }

    /**
     * @param array<string,string> $vars
     */
    public function ver(ServerRequestInterface $request, array $vars): string
    {
        return $this->ficha($this->encontrar($vars));
    }

    /**
     * @param array<string,string> $vars
     */
    public function publicar(ServerRequestInterface $request, array $vars): string|ResponseInterface
    {
        $evento = $this->encontrar($vars);
        try {
            $this->publicar->executar((int) $vars['id']);
        } catch (\DomainException $e) {
            return $this->ficha($evento, $e->getMessage());
        }
        $this->recados->deixar('Evento publicado. Ele já aparece no site e recebe inscrições.');

        return $this->redirecionar('/gestao/eventos/' . $vars['id']);
    }

    private function ficha(Evento $evento, ?string $erro = null): string
    {
        return $this->twig->render('@Eventos/ficha.html.twig', ['e' => $evento, 'agora' => $this->relogio->now(), 'erro' => $erro]);
    }

    /**
     * @param array<string,string> $vars
     */
    public function editar(ServerRequestInterface $request, array $vars): string
    {
        $id = (int) $vars['id'];
        $evento = $this->eventos->porId($id);
        if ($evento === null) {
            throw new NaoEncontrado('Não encontramos este evento. Ele pode ter sido excluído.');
        }

        return $this->formulario($id, $this->valoresDe($evento));
    }

    /**
     * @param array<string,string> $vars
     */
    public function atualizar(ServerRequestInterface $request, array $vars): string|ResponseInterface
    {
        $id = (int) $vars['id'];
        if ($this->eventos->porId($id) === null) {
            throw new NaoEncontrado('Não encontramos este evento. Ele pode ter sido excluído.');
        }
        $entrada = Entrada::doFormulario($request);

        try {
            $this->editar->executar($id, $entrada->ler(static fn (Leitor $l): AtualizacaoEvento => new AtualizacaoEvento(
                ...self::campos($l)
            )));
            $this->recados->deixar('Alterações salvas.');

            return $this->redirecionar('/gestao/eventos/' . $id);
        } catch (\DomainException | \InvalidArgumentException $e) {
            return $this->formulario($id, $entrada->valores(), $e->getMessage(), $entrada->erros());
        }
    }

    /**
     * @param array<string,string> $vars
     */
    public function confirmarExclusao(ServerRequestInterface $request, array $vars): string
    {
        return $this->telaDoMotivo($this->encontrar($vars), 'excluir', []);
    }

    /**
     * @param array<string,string> $vars
     */
    public function excluir(ServerRequestInterface $request, array $vars): string|ResponseInterface
    {
        return $this->comMotivo($request, $vars, 'excluir', $this->excluir->executar(...), '/gestao/eventos');
    }

    /**
     * @param array<string,string> $vars
     */
    public function confirmarCancelamento(ServerRequestInterface $request, array $vars): string
    {
        return $this->telaDoMotivo($this->encontrar($vars), 'cancelar', []);
    }

    /**
     * @param array<string,string> $vars
     */
    public function cancelar(ServerRequestInterface $request, array $vars): string|ResponseInterface
    {
        return $this->comMotivo($request, $vars, 'cancelar', $this->cancelar->executar(...), '/gestao/eventos/' . $vars['id']);
    }

    /**
     * @param array<string,string> $vars
     * @param 'excluir'|'cancelar' $acao
     * @param \Closure(int, string): void $executar
     */
    private function comMotivo(ServerRequestInterface $request, array $vars, string $acao, \Closure $executar, string $depois): string|ResponseInterface
    {
        $evento = $this->encontrar($vars);
        $entrada = Entrada::doFormulario($request);

        try {
            $executar((int) $vars['id'], $entrada->ler(static fn (Leitor $l): string => $l->justificativa()));
        } catch (\DomainException | \InvalidArgumentException $e) {
            return $this->telaDoMotivo($evento, $acao, $entrada->valores(), $e->getMessage(), $entrada->erros());
        }

        $this->recados->deixar($acao === 'excluir' ? 'Evento excluído: ' . $evento->titulo() . '.' : 'Evento cancelado. Avise os inscritos.');

        return $this->redirecionar($depois);
    }

    /**
     * @param 'excluir'|'cancelar' $acao
     * @param array<string,mixed> $valores
     * @param array<string,string> $erros
     */
    private function telaDoMotivo(Evento $evento, string $acao, array $valores, ?string $erro = null, array $erros = []): string
    {
        $endereco = '/gestao/eventos/' . $evento->id();

        return $this->twig->render('justificar.html.twig', [
            'titulo' => ($acao === 'excluir' ? 'Excluir ' : 'Cancelar ') . $evento->titulo() . '?',
            'explicacao' => $acao === 'excluir'
                ? 'O evento sai de todas as listas. O histórico é preservado. Se ele foi divulgado e não vai acontecer, prefira cancelar.'
                : 'O evento sai da divulgação e para de receber inscrições e pagamentos. As inscrições feitas continuam registradas. '
                    . 'O sistema ainda não avisa os inscritos: avise-os.',
            'acao' => $endereco . '/' . $acao,
            'botao' => $acao === 'excluir' ? 'Excluir evento' : 'Cancelar evento',
            'voltar' => $endereco,
            'valores' => $valores,
            'erro' => $erro,
            'erros' => $erros,
        ]);
    }

    /**
     * @param array<string,string> $vars
     */
    private function encontrar(array $vars): Evento
    {
        return $this->eventos->porId((int) $vars['id'])
            ?? throw new NaoEncontrado('Não encontramos este evento. Ele pode ter sido excluído.');
    }

    /**
     * Os campos do formulário, iguais ao criar e ao editar.
     *
     * @return array{titulo:string, inicioEm:string, taxaAssociado:string, taxaConvidado:string, descricao:?string,
     *               local:?string, inscricoesAte:?string, vagas:?int, situacao:string}
     */
    private static function campos(Leitor $l): array
    {
        $data = new Aceito(EntradaEvento::dataObrigatoria(...));
        $valor = new Aceito(Dinheiro::deTexto(...));

        return [
            'titulo' => $l->texto('titulo', 'Título', 150),
            'inicioEm' => $l->texto('inicio_em', 'Início', 20, $data),
            'taxaAssociado' => $l->textoOpcional('taxa_associado', 'Taxa associado', 20, $valor) ?? '',
            'taxaConvidado' => $l->textoOpcional('taxa_convidado', 'Taxa convidado', 20, $valor) ?? '',
            'descricao' => $l->textoLongoOpcional('descricao', 'Descrição', 5000),
            'local' => $l->textoOpcional('local', 'Local', 150),
            'inscricoesAte' => $l->textoOpcional('inscricoes_ate', 'Inscrições até', 20, $data),
            'vagas' => $l->inteiroOpcional('vagas', 'Vagas', 0, 100000),
            'situacao' => $l->opcao(
                'situacao',
                'Situação',
                array_column(SituacaoEvento::cases(), 'value'),
                SituacaoEvento::Rascunho->value,
            ),
        ];
    }

    /**
     * @param array<string,mixed> $valores
     * @param array<string,string> $erros
     */
    private function formulario(?int $id, array $valores, ?string $erro = null, array $erros = []): string
    {
        return $this->twig->render('@Eventos/form.html.twig', [
            'modo' => $id === null ? 'novo' : 'editar',
            'acao' => '/gestao/eventos' . ($id === null ? '' : '/' . $id),
            'situacoes' => $this->situacoes(($valores['situacao'] ?? '') === SituacaoEvento::Cancelado->value),
            'erro' => $erro,
            'erros' => $erros,
            'valores' => $valores,
        ]);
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
     * "Cancelado" só aparece em quem já está: cancelar tem caminho próprio, que pede o motivo.
     *
     * @return list<array{value:string, rotulo:string}>
     */
    private function situacoes(bool $cancelado): array
    {
        return array_map(
            static fn (SituacaoEvento $s): array => ['value' => $s->value, 'rotulo' => $s->rotulo()],
            array_filter(
                SituacaoEvento::cases(),
                static fn (SituacaoEvento $s): bool => $cancelado || $s !== SituacaoEvento::Cancelado,
            ),
        );
    }

    private function redirecionar(string $destino): ResponseInterface
    {
        return $this->psr17->createResponse(302)->withHeader('Location', $destino);
    }
}
