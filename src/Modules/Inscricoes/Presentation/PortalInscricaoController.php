<?php

declare(strict_types=1);

namespace Clube\Modules\Inscricoes\Presentation;

use Clube\Modules\Eventos\Domain\EventoRepository;
use Clube\Modules\Inscricoes\Application\CancelarInscricao;
use Clube\Modules\Inscricoes\Application\InscreverAssociado;
use Clube\Modules\Inscricoes\Domain\InscricaoRepository;
use Nyholm\Psr7\Factory\Psr17Factory;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Twig\Environment;

/**
 * Inscrições no PORTAL do associado (área externa). Escopo por dono: usa sempre
 * o associado do usuário logado, nunca um id da URL para identificar a pessoa.
 */
final class PortalInscricaoController
{
    public function __construct(
        private readonly Environment $twig,
        private readonly EventoRepository $eventos,
        private readonly InscricaoRepository $inscricoes,
        private readonly InscreverAssociado $inscrever,
        private readonly CancelarInscricao $cancelar,
        private readonly Psr17Factory $psr17,
    ) {
    }

    /**
     * @param array<string,string> $vars
     */
    public function eventos(ServerRequestInterface $request, array $vars = []): string
    {
        return $this->renderEventos($request, null);
    }

    private function renderEventos(ServerRequestInterface $request, ?string $erro): string
    {
        $associadoId = $this->meuAssociadoId($request);
        $agora = new \DateTimeImmutable('now');

        $lista = [];
        foreach ($this->eventos->publicados() as $evento) {
            $id = $evento->id();
            if ($id === null) {
                continue;
            }
            $lista[] = [
                'evento' => $evento,
                'aberto' => $evento->inscricoesAbertas($agora),
                'inscrito' => $this->inscricoes->existeAtivaDoAssociado($id, $associadoId),
            ];
        }

        return $this->twig->render('inscricoes/portal_eventos.html.twig', [
            'itens' => $lista,
            'erro' => $erro,
        ]);
    }

    /**
     * @param array<string,string> $vars
     */
    public function inscrever(ServerRequestInterface $request, array $vars): string|ResponseInterface
    {
        $associadoId = $this->meuAssociadoId($request);

        try {
            $this->inscrever->executar((int) $vars['id'], $associadoId);
        } catch (\DomainException $e) {
            return $this->renderEventos($request, $e->getMessage());
        }

        return $this->redirecionar('/portal/inscricoes');
    }

    /**
     * @param array<string,string> $vars
     */
    public function minhas(ServerRequestInterface $request, array $vars = []): string
    {
        return $this->renderMinhas($request, null);
    }

    private function renderMinhas(ServerRequestInterface $request, ?string $erro): string
    {
        $associadoId = $this->meuAssociadoId($request);

        $linhas = [];
        foreach ($this->inscricoes->doAssociado($associadoId) as $inscricao) {
            $linhas[] = [
                'inscricao' => $inscricao,
                'evento' => $this->eventos->porId($inscricao->eventoId()),
            ];
        }

        return $this->twig->render('inscricoes/portal_minhas.html.twig', [
            'linhas' => $linhas,
            'erro' => $erro,
        ]);
    }

    /**
     * @param array<string,string> $vars
     */
    public function cancelarInscricao(ServerRequestInterface $request, array $vars): string|ResponseInterface
    {
        $associadoId = $this->meuAssociadoId($request);

        try {
            $this->cancelar->executar((int) $vars['id'], $associadoId);
        } catch (\DomainException $e) {
            return $this->renderMinhas($request, $e->getMessage());
        }

        return $this->redirecionar('/portal/inscricoes');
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
        return $this->psr17->createResponse(302)->withHeader('Location', $destino);
    }
}
