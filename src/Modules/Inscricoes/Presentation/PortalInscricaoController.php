<?php

declare(strict_types=1);

namespace Clube\Modules\Inscricoes\Presentation;

use Clube\Kernel\Http\NaoEncontrado;
use Clube\Modules\Eventos\Domain\EventoRepository;
use Clube\Modules\Inscricoes\Application\CancelarInscricao;
use Clube\Modules\Inscricoes\Application\InscreverAssociado;
use Clube\Modules\Inscricoes\Domain\Inscricao;
use Clube\Modules\Inscricoes\Domain\InscricaoRepository;
use Nyholm\Psr7\Factory\Psr17Factory;
use Psr\Clock\ClockInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Twig\Environment;

/**
 * Inscrições no PORTAL do associado (área externa). Escopo por dono: usa sempre
 * o associado do usuário logado, nunca um id da URL para identificar a pessoa.
 *
 * O caminho tem uma decisão por tela: eventos -> evento (inscrever) -> inscrição
 * (pagar, cancelar). Cada uma tem endereço próprio.
 */
final class PortalInscricaoController
{
    public function __construct(
        private readonly Environment $twig,
        private readonly EventoRepository $eventos,
        private readonly InscricaoRepository $inscricoes,
        private readonly InscreverAssociado $inscrever,
        private readonly CancelarInscricao $cancelar,
        private readonly AgendaDoAssociado $agenda,
        private readonly ClockInterface $relogio,
        private readonly Psr17Factory $psr17,
    ) {
    }

    /**
     * @param array<string,string> $vars
     */
    public function eventos(ServerRequestInterface $request, array $vars = []): string
    {
        return $this->twig->render('@Inscricoes/portal_eventos.html.twig', [
            'itens' => $this->agenda->proximosEventos($this->meuAssociadoId($request)),
        ]);
    }

    /**
     * @param array<string,string> $vars
     */
    public function evento(ServerRequestInterface $request, array $vars): string
    {
        return $this->telaDoEvento((int) $vars['id'], $this->meuAssociadoId($request), null);
    }

    /**
     * @param array<string,string> $vars
     */
    public function inscrever(ServerRequestInterface $request, array $vars): string|ResponseInterface
    {
        $associadoId = $this->meuAssociadoId($request);

        try {
            $id = $this->inscrever->executar((int) $vars['id'], $associadoId);
        } catch (\DomainException $e) {
            return $this->telaDoEvento((int) $vars['id'], $associadoId, $e->getMessage());
        }

        return $this->redirecionar('/portal/inscricoes/' . $id);
    }

    /**
     * @param array<string,string> $vars
     */
    public function minhas(ServerRequestInterface $request, array $vars = []): string
    {
        return $this->twig->render(
            '@Inscricoes/portal_minhas.html.twig',
            $this->agenda->inscricoes($this->meuAssociadoId($request)),
        );
    }

    /**
     * @param array<string,string> $vars
     */
    public function inscricao(ServerRequestInterface $request, array $vars): string
    {
        return $this->telaDaInscricao($this->minhaInscricao($request, $vars), null);
    }

    /**
     * @param array<string,string> $vars
     */
    public function cancelarInscricao(ServerRequestInterface $request, array $vars): string|ResponseInterface
    {
        $inscricao = $this->minhaInscricao($request, $vars);

        try {
            $this->cancelar->executar((int) $vars['id'], $this->meuAssociadoId($request));
        } catch (\DomainException $e) {
            return $this->telaDaInscricao($inscricao, $e->getMessage());
        }

        return $this->redirecionar('/portal/inscricoes/' . $vars['id']);
    }

    private function telaDoEvento(int $id, int $associadoId, ?string $erro): string
    {
        $evento = $this->eventos->porId($id);
        if ($evento === null || !$evento->situacao()->ehPublico()) {
            throw new NaoEncontrado('Este evento não existe ou não está mais disponível.');
        }

        return $this->twig->render('@Inscricoes/portal_evento.html.twig', [
            'item' => $this->agenda->item($evento, $associadoId),
            'erro' => $erro,
        ]);
    }

    private function telaDaInscricao(Inscricao $inscricao, ?string $erro): string
    {
        $evento = $this->eventos->porId($inscricao->eventoId());

        return $this->twig->render('@Inscricoes/portal_inscricao.html.twig', [
            'inscricao' => $inscricao,
            'evento' => $evento,
            'pode_cancelar' => $inscricao->situacao()->estaAtiva()
                && ($evento === null || !$evento->jaPassou($this->relogio->now())),
            'erro' => $erro,
        ]);
    }

    /**
     * A de outra pessoa é tratada como inexistente: não confirma que ela existe.
     *
     * @param array<string,string> $vars
     */
    private function minhaInscricao(ServerRequestInterface $request, array $vars): Inscricao
    {
        $inscricao = $this->inscricoes->porId((int) $vars['id']);
        if ($inscricao === null || !$inscricao->pertenceA($this->meuAssociadoId($request))) {
            throw new NaoEncontrado('Não encontramos esta inscrição na sua conta.');
        }

        return $inscricao;
    }

    private function meuAssociadoId(ServerRequestInterface $request): int
    {
        /** @var array<string,mixed>|null $user */
        $user = $request->getAttribute('user');
        $associadoId = is_array($user) ? ($user['associado_id'] ?? null) : null;

        // A área 'portal' já garante o vínculo; esta checagem é defensiva.
        if (!is_int($associadoId)) {
            throw new \DomainException('Sua conta não está vinculada a um associado.');
        }

        return $associadoId;
    }

    private function redirecionar(string $destino): ResponseInterface
    {
        return $this->psr17->createResponse(303)->withHeader('Location', $destino);
    }
}
