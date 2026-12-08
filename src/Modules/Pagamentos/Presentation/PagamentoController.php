<?php

declare(strict_types=1);

namespace Clube\Modules\Pagamentos\Presentation;

use Clube\Modules\Pagamentos\Application\IniciarPagamento;
use Clube\Modules\Pagamentos\Application\ProcessarAviso;
use Clube\Modules\Pagamentos\Domain\AvisoInvalido;
use Nyholm\Psr7\Factory\Psr17Factory;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Log\LoggerInterface;
use Twig\Environment;

/**
 * Início do pagamento (associado no portal, convidado pelo código da inscrição)
 * e recebimento do aviso do provedor.
 */
final class PagamentoController
{
    public function __construct(
        private readonly IniciarPagamento $iniciar,
        private readonly ProcessarAviso $processar,
        private readonly Environment $twig,
        private readonly Psr17Factory $psr17,
        private readonly LoggerInterface $logger,
    ) {
    }

    /**
     * @param array<string,string> $vars
     */
    public function pagarNoPortal(ServerRequestInterface $request, array $vars): ResponseInterface
    {
        /** @var array<string,mixed>|null $user */
        $user = $request->getAttribute('user');
        $associadoId = is_array($user) ? ($user['associado_id'] ?? null) : null;

        return $this->levarAoPagamento(
            fn (): string => is_int($associadoId)
                ? $this->iniciar->doAssociado((int) $vars['id'], $associadoId)
                : throw new \DomainException('Sua conta não está vinculada a um associado.'),
            '/portal/inscricoes/' . $vars['id'],
        );
    }

    /**
     * @param array<string,string> $vars
     */
    public function pagarComoConvidado(ServerRequestInterface $request, array $vars): ResponseInterface
    {
        return $this->levarAoPagamento(
            fn (): string => $this->iniciar->doConvidado($vars['codigo']),
            '/inscricao/' . $vars['codigo'],
        );
    }

    /**
     * Aviso do provedor (máquina a máquina). Público por natureza: quem protege
     * é a conferência de autenticidade feita pelo gateway.
     *
     * @param array<string,string> $vars
     */
    public function receberAviso(ServerRequestInterface $request, array $vars = []): ResponseInterface
    {
        $cabecalhos = [];
        foreach (array_keys($request->getHeaders()) as $nome) {
            $cabecalhos[strtolower((string) $nome)] = $request->getHeaderLine((string) $nome);
        }

        try {
            $this->processar->executar((string) $request->getBody(), $cabecalhos);
        } catch (AvisoInvalido $e) {
            $this->logger->warning('Aviso de pagamento recusado.', ['motivo' => $e->getMessage()]);

            return $this->json(400, ['erro' => 'Aviso inválido.']);
        }

        return $this->json(200, ['recebido' => true]);
    }

    /**
     * @param \Closure(): string $iniciar
     */
    private function levarAoPagamento(\Closure $iniciar, string $voltar): ResponseInterface
    {
        try {
            return $this->psr17->createResponse(303)->withHeader('Location', $iniciar());
        } catch (\DomainException $e) {
            $resposta = $this->psr17->createResponse(409)
                ->withHeader('Content-Type', 'text/html; charset=utf-8');
            $resposta->getBody()->write($this->twig->render('@Pagamentos/indisponivel.html.twig', [
                'motivo' => $e->getMessage(),
                'voltar' => $voltar,
            ]));

            return $resposta;
        }
    }

    /**
     * @param array<string,mixed> $dados
     */
    private function json(int $status, array $dados): ResponseInterface
    {
        $resposta = $this->psr17->createResponse($status)
            ->withHeader('Content-Type', 'application/json; charset=utf-8');
        $resposta->getBody()->write(json_encode($dados, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));

        return $resposta;
    }
}
