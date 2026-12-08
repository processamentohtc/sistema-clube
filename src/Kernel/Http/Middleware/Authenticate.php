<?php

declare(strict_types=1);

namespace Clube\Kernel\Http\Middleware;

use Clube\Kernel\Auth\Recados;
use Clube\Kernel\Auth\SessionAuth;
use Clube\Kernel\Auth\TokenAuth;
use Clube\Kernel\Support\Navegacao;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Identifica o usuário da requisição e o coloca no atributo 'user'.
 *
 * Duas formas de acesso, nesta ordem:
 *  1. token Bearer (Authorization: Bearer ...) — acesso de MÁQUINA (integração/app);
 *  2. sessão (web) — pessoas navegando.
 * Em CLI/testes sem nenhum dos dois, o usuário fica nulo (anônimo).
 */
final class Authenticate implements MiddlewareInterface
{
    public function __construct(
        private readonly SessionAuth $sessao,
        private readonly TokenAuth $token,
        private readonly Navegacao $navegacao,
        private readonly Recados $recados,
    ) {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $maquina = $this->porToken($request);
        $usuario = $maquina ?? $this->sessao->usuarioAtual();
        $this->navegacao->situar($usuario, $request->getUri()->getPath());
        $this->recados->situar($request->getUri()->getPath());

        $resposta = $handler->handle(
            $request
                ->withAttribute('user', $usuario)
                ->withAttribute('por_token', $maquina !== null)
        );
        $this->recados->entregar($resposta->getHeaderLine('Location'));

        return $resposta;
    }

    /**
     * @return array<string,mixed>|null
     */
    private function porToken(ServerRequestInterface $request): ?array
    {
        $cabecalho = $request->getHeaderLine('Authorization');
        if (preg_match('/^Bearer\s+(\S+)$/i', $cabecalho, $m) !== 1) {
            return null;
        }

        return $this->token->autenticar($m[1]);
    }
}
