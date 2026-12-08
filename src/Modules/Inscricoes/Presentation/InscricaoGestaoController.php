<?php

declare(strict_types=1);

namespace Clube\Modules\Inscricoes\Presentation;

use Clube\Kernel\Auth\Recados;
use Clube\Kernel\Entrada\Entrada;
use Clube\Kernel\Entrada\Leitor;
use Clube\Kernel\Events\EventDispatcher;
use Clube\Kernel\Http\NaoEncontrado;
use Clube\Kernel\Support\Planilha;
use Clube\Modules\Associados\Domain\AssociadoRepository;
use Clube\Modules\Eventos\Domain\Evento;
use Clube\Modules\Eventos\Domain\EventoRepository;
use Clube\Modules\Eventos\Domain\SituacaoEvento;
use Clube\Modules\Inscricoes\Application\CancelarPelaEquipe;
use Clube\Modules\Inscricoes\Application\ChamarDaEspera;
use Clube\Modules\Inscricoes\Application\ConfirmarInscricao;
use Clube\Modules\Inscricoes\Application\GerarTokenConvite;
use Clube\Modules\Inscricoes\Application\InscreverAssociado;
use Clube\Modules\Inscricoes\Application\PessoasInscritas;
use Clube\Modules\Inscricoes\Domain\Inscricao;
use Clube\Modules\Inscricoes\Domain\InscricaoRepository;
use Clube\Modules\Inscricoes\Domain\InscritosExportados;
use Clube\Modules\Inscricoes\Domain\PessoaInscrita;
use Clube\Modules\Inscricoes\Domain\SituacaoInscricao;
use Clube\Shared\Pagina;
use Clube\Shared\TextoDeBusca;
use Nyholm\Psr7\Factory\Psr17Factory;
use Psr\Clock\ClockInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Twig\Environment;

/**
 * O trabalho da equipe com os inscritos de um evento: achar, inscrever quem ligou, confirmar,
 * chamar da espera e cancelar. Ver exige 'inscricoes.ver'; o resto, 'inscricoes.editar'.
 */
final class InscricaoGestaoController
{
    public function __construct(
        private readonly Environment $twig,
        private readonly EventoRepository $eventos,
        private readonly InscricaoRepository $inscricoes,
        private readonly AssociadoRepository $associados,
        private readonly PessoasInscritas $pessoas,
        private readonly ConsultaInscricoes $consulta,
        private readonly GerarTokenConvite $gerarToken,
        private readonly InscreverAssociado $inscrever,
        private readonly ConfirmarInscricao $confirmar,
        private readonly ChamarDaEspera $chamar,
        private readonly CancelarPelaEquipe $cancelar,
        private readonly Planilha $planilha,
        private readonly EventDispatcher $events,
        private readonly Recados $recados,
        private readonly ClockInterface $relogio,
        private readonly Psr17Factory $psr17,
    ) {
    }

    /**
     * Gera (ou regenera) o link público de convite do evento.
     *
     * @param array<string,string> $vars
     */
    public function gerarConvite(ServerRequestInterface $request, array $vars): ResponseInterface
    {
        $id = (int) $vars['id'];
        try {
            $this->gerarToken->executar($id);
        } catch (\DomainException) {
            throw new NaoEncontrado('Não encontramos este evento. Ele pode ter sido excluído.');
        }
        $this->recados->deixar('Link para convidados pronto para enviar.');

        return $this->redirecionar('/gestao/eventos/' . $id);
    }

    /**
     * @param array<string,string> $vars
     */
    public function doEvento(ServerRequestInterface $request, array $vars): string
    {
        $evento = $this->evento($vars);
        [$termo, $pagina] = Entrada::daLista($request);
        $situacao = Entrada::filtroDaLista($request, 'situacao', array_column(SituacaoInscricao::cases(), 'value'));
        $quantas = $this->inscricoes->contarPorSituacao((int) $vars['id']);

        $filtros = [['valor' => '', 'rotulo' => 'Todas', 'quantos' => array_sum($quantas) - $quantas[SituacaoInscricao::Cancelada->value]]];
        foreach (SituacaoInscricao::cases() as $opcao) {
            if ($quantas[$opcao->value] > 0 || $opcao->value === $situacao) {
                $filtros[] = ['valor' => $opcao->value, 'rotulo' => $opcao->rotulo(), 'quantos' => $quantas[$opcao->value]];
            }
        }

        return $this->twig->render('@Inscricoes/gestao_lista.html.twig', [
            'evento' => $evento,
            'vagas' => $this->consulta->vagas($evento),
            'pagina' => Pagina::de($this->linhas((int) $vars['id'], SituacaoInscricao::tryFrom($situacao), $termo), $pagina),
            'filtros' => $filtros,
            'situacao' => $situacao,
            'termo' => $termo,
            'aberto' => $evento->inscricoesAbertas($this->relogio->now()),
        ]);
    }

    /**
     * Para a portaria conferir a entrada, ou para quem organiza.
     *
     * @param array<string,string> $vars
     */
    public function planilha(ServerRequestInterface $request, array $vars): ResponseInterface
    {
        $evento = $this->evento($vars);
        $linhas = $this->linhas((int) $vars['id'], null, '');
        $this->events->dispatch(new InscritosExportados((int) $vars['id'], $evento->titulo(), count($linhas)));

        return $this->planilha->baixar(
            'inscritos-' . $vars['id'] . '.csv',
            ['Nome', 'Tipo', 'Situação', 'Valor', 'Telefone', 'E-mail'],
            array_map(static fn (array $linha): array => [
                $linha['pessoa']->nome,
                $linha['pessoa']->tipo(),
                $linha['inscricao']->situacao()->rotulo(),
                $linha['inscricao']->valor()->formatado(),
                $linha['pessoa']->telefone,
                $linha['pessoa']->email,
            ], $linhas),
        );
    }

    /**
     * Escolher o associado que a equipe vai inscrever.
     *
     * @param array<string,string> $vars
     */
    public function escolherAssociado(ServerRequestInterface $request, array $vars): string
    {
        [$termo, $pagina] = Entrada::daLista($request);

        return $this->telaDeEscolha($this->evento($vars), $termo, $pagina);
    }

    /**
     * @param array<string,string> $vars
     */
    public function inscrever(ServerRequestInterface $request, array $vars): string|ResponseInterface
    {
        $evento = $this->evento($vars);
        $entrada = Entrada::doFormulario($request);

        try {
            $associadoId = $entrada->ler(static fn (Leitor $l): int => $l->inteiroOpcional('associado_id', 'Associado', 1, PHP_INT_MAX) ?? 0);
            $associado = $this->associados->porId($associadoId) ?? throw new \DomainException('Escolha um associado da lista.');
            $id = $this->inscrever->executar((int) $vars['id'], $associadoId, $associado->nome());
        } catch (\DomainException | \InvalidArgumentException $e) {
            return $this->telaDeEscolha($evento, '', 1, $e->getMessage());
        }
        $this->recados->deixar('Inscrição feita.');

        return $this->redirecionar('/gestao/eventos/inscricao/' . $id);
    }

    /**
     * @param array<string,string> $vars
     */
    public function ver(ServerRequestInterface $request, array $vars): string
    {
        return $this->ficha($this->inscricao($vars));
    }

    /**
     * @param array<string,string> $vars
     */
    public function pedirConfirmacao(ServerRequestInterface $request, array $vars): string
    {
        return $this->telaDeConfirmacao($this->inscricao($vars), []);
    }

    /**
     * @param array<string,string> $vars
     */
    public function confirmar(ServerRequestInterface $request, array $vars): string|ResponseInterface
    {
        $inscricao = $this->inscricao($vars);
        $entrada = Entrada::doFormulario($request);

        try {
            $this->confirmar->executar((int) $vars['id'], $entrada->ler(static fn (Leitor $l): string => $l->justificativa()));
        } catch (\DomainException | \InvalidArgumentException $e) {
            return $this->telaDeConfirmacao($inscricao, $entrada->valores(), $e->getMessage(), $entrada->erros());
        }
        $this->recados->deixar('Inscrição confirmada.');

        return $this->redirecionar('/gestao/eventos/inscricao/' . $vars['id']);
    }

    /**
     * @param array<string,string> $vars
     */
    public function chamar(ServerRequestInterface $request, array $vars): string|ResponseInterface
    {
        $inscricao = $this->inscricao($vars);
        try {
            $this->chamar->executar((int) $vars['id']);
        } catch (\DomainException $e) {
            return $this->ficha($inscricao, $e->getMessage());
        }
        $this->recados->deixar('A vaga é desta pessoa. Avise-a: o sistema ainda não envia mensagens.');

        return $this->redirecionar('/gestao/eventos/inscricao/' . $vars['id']);
    }

    /**
     * @param array<string,string> $vars
     */
    public function pedirCancelamento(ServerRequestInterface $request, array $vars): string
    {
        return $this->telaDeCancelamento($this->inscricao($vars), []);
    }

    /**
     * @param array<string,string> $vars
     */
    public function cancelar(ServerRequestInterface $request, array $vars): string|ResponseInterface
    {
        $inscricao = $this->inscricao($vars);
        $entrada = Entrada::doFormulario($request);

        try {
            $this->cancelar->executar((int) $vars['id'], $entrada->ler(static fn (Leitor $l): string => $l->justificativa()));
        } catch (\DomainException | \InvalidArgumentException $e) {
            return $this->telaDeCancelamento($inscricao, $entrada->valores(), $e->getMessage(), $entrada->erros());
        }
        $espera = $this->inscricoes->contarPorSituacao($inscricao->eventoId())[SituacaoInscricao::ListaEspera->value];
        $this->recados->deixar('Inscrição cancelada.' . ($espera > 0 && $inscricao->situacao()->ocupaVaga() ? ' Há gente na lista de espera para chamar.' : ''));

        return $this->redirecionar('/gestao/eventos/inscricao/' . $vars['id']);
    }

    /**
     * Em ordem alfabética; a lista de espera, por ordem de chegada. Canceladas, só se pedidas.
     *
     * @return list<array{inscricao:Inscricao, pessoa:PessoaInscrita}>
     */
    private function linhas(int $eventoId, ?SituacaoInscricao $situacao, string $termo): array
    {
        $inscricoes = array_values(array_filter(
            $this->inscricoes->doEvento($eventoId),
            static fn (Inscricao $i): bool => $situacao === null ? $i->situacao()->estaAtiva() : $i->situacao() === $situacao,
        ));
        $linhas = array_map(
            static fn (Inscricao $i, PessoaInscrita $p): array => ['inscricao' => $i, 'pessoa' => $p],
            $inscricoes,
            $this->pessoas->deVarias($inscricoes),
        );

        $linhas = array_values(array_filter(
            $linhas,
            static fn (array $linha): bool => TextoDeBusca::acha($termo, $linha['pessoa']->nome),
        ));
        if ($situacao !== SituacaoInscricao::ListaEspera) {
            usort($linhas, static fn (array $a, array $b): int => TextoDeBusca::de($a['pessoa']->nome) <=> TextoDeBusca::de($b['pessoa']->nome));
        }

        return $linhas;
    }

    private function ficha(Inscricao $inscricao, ?string $erro = null): string
    {
        $evento = $this->eventos->porId($inscricao->eventoId());

        return $this->twig->render('@Inscricoes/gestao_inscricao.html.twig', [
            'inscricao' => $inscricao,
            'evento' => $evento,
            'pessoa' => $this->pessoas->de($inscricao),
            'valendo' => $evento !== null && $evento->situacao() !== SituacaoEvento::Cancelado,
            'erro' => $erro,
        ]);
    }

    private function telaDeEscolha(Evento $evento, string $termo, int $pagina, ?string $erro = null): string
    {
        return $this->twig->render('@Inscricoes/gestao_inscrever.html.twig', [
            'evento' => $evento,
            'termo' => $termo,
            'pagina' => $termo === '' ? null : $this->associados->procurar($termo, null, $pagina),
            'erro' => $erro,
        ]);
    }

    /**
     * @param array<string,mixed> $valores
     * @param array<string,string> $erros
     */
    private function telaDeConfirmacao(Inscricao $inscricao, array $valores, ?string $erro = null, array $erros = []): string
    {
        $endereco = '/gestao/eventos/inscricao/' . $inscricao->id();

        return $this->twig->render('justificar.html.twig', [
            'titulo' => 'Confirmar ' . $this->pessoas->de($inscricao)->nome . '?',
            'explicacao' => sprintf(
                'Use quando a taxa de %s foi acertada sem o pagamento online. A pessoa não poderá mais pagar pelo site.',
                $inscricao->valor()->formatado(),
            ),
            'rotulo' => 'Como foi acertado',
            'perigoso' => false,
            'acao' => $endereco . '/confirmar',
            'botao' => 'Confirmar inscrição',
            'voltar' => $endereco,
            'valores' => $valores,
            'erro' => $erro,
            'erros' => $erros,
        ]);
    }

    /**
     * @param array<string,mixed> $valores
     * @param array<string,string> $erros
     */
    private function telaDeCancelamento(Inscricao $inscricao, array $valores, ?string $erro = null, array $erros = []): string
    {
        $endereco = '/gestao/eventos/inscricao/' . $inscricao->id();

        return $this->twig->render('justificar.html.twig', [
            'titulo' => 'Cancelar a inscrição de ' . $this->pessoas->de($inscricao)->nome . '?',
            'explicacao' => 'A vaga fica livre. Se a pessoa já pagou, a devolução é combinada com ela: o sistema não devolve sozinho.',
            'acao' => $endereco . '/cancelar',
            'botao' => 'Cancelar inscrição',
            'voltar' => $endereco,
            'valores' => $valores,
            'erro' => $erro,
            'erros' => $erros,
        ]);
    }

    /**
     * @param array<string,string> $vars
     */
    private function evento(array $vars): Evento
    {
        return $this->eventos->porId((int) $vars['id'])
            ?? throw new NaoEncontrado('Não encontramos este evento. Ele pode ter sido excluído.');
    }

    /**
     * @param array<string,string> $vars
     */
    private function inscricao(array $vars): Inscricao
    {
        return $this->inscricoes->porId((int) $vars['id']) ?? throw new NaoEncontrado('Não encontramos esta inscrição.');
    }

    private function redirecionar(string $destino): ResponseInterface
    {
        return $this->psr17->createResponse(303)->withHeader('Location', $destino);
    }
}
