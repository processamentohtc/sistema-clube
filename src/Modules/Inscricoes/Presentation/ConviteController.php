<?php

declare(strict_types=1);

namespace Clube\Modules\Inscricoes\Presentation;

use Clube\Modules\Eventos\Domain\Evento;
use Clube\Modules\Eventos\Domain\EventoRepository;
use Clube\Modules\Inscricoes\Application\InscreverConvidado;
use Clube\Modules\Inscricoes\Domain\DadosConvidado;
use Clube\Modules\Inscricoes\Domain\InscricaoRepository;
use Nyholm\Psr7\Factory\Psr17Factory;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Twig\Environment;

/**
 * Página PÚBLICA por token: inscrição de convidado (sem conta). O link carrega
 * um token que identifica um único evento; cada acesso é auditado. Coleta dados
 * pessoais com consentimento LGPD (doc 10 §1.2/§4).
 */
final class ConviteController
{
    public function __construct(
        private readonly Environment $twig,
        private readonly EventoRepository $eventos,
        private readonly InscricaoRepository $inscricoes,
        private readonly InscreverConvidado $inscrever,
        private readonly Psr17Factory $psr17,
    ) {
    }

    /**
     * @param array<string,string> $vars
     */
    public function abrir(ServerRequestInterface $request, array $vars): string|ResponseInterface
    {
        $evento = $this->eventos->porToken((string) $vars['token']);
        if (!$evento instanceof Evento) {
            return $this->indisponivel('Este link de convite é inválido ou foi desativado.');
        }

        return $this->twig->render('convite/formulario.html.twig', [
            'evento' => $evento,
            'token' => (string) $vars['token'],
            'aberto' => $evento->inscricoesAbertas(new \DateTimeImmutable('now')),
            'erro' => null,
            'valores' => [],
        ]);
    }

    /**
     * @param array<string,string> $vars
     */
    public function inscrever(ServerRequestInterface $request, array $vars): string|ResponseInterface
    {
        $token = (string) $vars['token'];
        $evento = $this->eventos->porToken($token);
        if (!$evento instanceof Evento) {
            return $this->indisponivel('Este link de convite é inválido ou foi desativado.');
        }

        $eventoId = $evento->id();
        if ($eventoId === null) {
            return $this->indisponivel('Este evento não está disponível.');
        }

        /** @var array<string,mixed> $dados */
        $dados = (array) $request->getParsedBody();

        try {
            $convidado = new DadosConvidado(
                nome: trim((string) ($dados['nome'] ?? '')),
                email: ($dados['email'] ?? '') !== '' ? (string) $dados['email'] : null,
                telefone: ($dados['telefone'] ?? '') !== '' ? (string) $dados['telefone'] : null,
            );

            $id = $this->inscrever->executar($eventoId, $convidado, ($dados['consentimento'] ?? '') !== '');
        } catch (\DomainException $e) {
            return $this->twig->render('convite/formulario.html.twig', [
                'evento' => $evento,
                'token' => $token,
                'aberto' => $evento->inscricoesAbertas(new \DateTimeImmutable('now')),
                'erro' => $e->getMessage(),
                'valores' => $dados,
            ]);
        }

        // Endereço próprio do comprovante: pode ser guardado, e recarregar a
        // página não repete a inscrição.
        return $this->psr17->createResponse(303)
            ->withHeader('Location', '/inscricao/' . $this->inscricoes->porId($id)?->codigo());
    }

    /**
     * Comprovante do convidado, pelo código da própria inscrição.
     *
     * @param array<string,string> $vars
     */
    public function comprovante(ServerRequestInterface $request, array $vars): string|ResponseInterface
    {
        $inscricao = $this->inscricoes->porCodigo($vars['codigo']);
        if ($inscricao === null) {
            return $this->indisponivel('Não encontramos esta inscrição.');
        }

        return $this->twig->render('convite/comprovante.html.twig', [
            'inscricao' => $inscricao,
            'evento' => $this->eventos->porId($inscricao->eventoId()),
        ]);
    }

    private function indisponivel(string $motivo): ResponseInterface
    {
        $html = $this->twig->render('convite/indisponivel.html.twig', ['motivo' => $motivo]);
        $resposta = $this->psr17->createResponse(404)
            ->withHeader('Content-Type', 'text/html; charset=utf-8');
        $resposta->getBody()->write($html);

        return $resposta;
    }
}
