<?php

declare(strict_types=1);

namespace Clube\Modules\Identidade\Presentation;

use Clube\Kernel\Auth\SessionAuth;
use Nyholm\Psr7\Factory\Psr17Factory;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Twig\Environment;

final class LoginController
{
    public function __construct(
        private readonly Environment $twig,
        private readonly SessionAuth $auth,
        private readonly Psr17Factory $psr17,
    ) {
    }

    public function mostrar(ServerRequestInterface $request): string|ResponseInterface
    {
        $usuario = $this->auth->usuarioAtual();
        if ($usuario !== null) {
            return $this->redirecionar($this->destino($usuario));
        }

        return $this->twig->render('identidade/entrar.html.twig', ['erro' => null]);
    }

    public function entrar(ServerRequestInterface $request): string|ResponseInterface
    {
        /** @var array<string,mixed> $dados */
        $dados = (array) $request->getParsedBody();
        $email = trim((string) ($dados['email'] ?? ''));
        $senha = (string) ($dados['senha'] ?? '');

        if ($this->auth->entrar($email, $senha)) {
            return $this->redirecionar($this->destino($this->auth->usuarioAtual()));
        }

        return $this->twig->render('identidade/entrar.html.twig', [
            'erro' => 'E-mail ou senha incorretos.',
        ]);
    }

    /**
     * Usuário operacional vai para a área interna; usuário de portal, para o portal.
     *
     * @param array{operacional:bool}|null $usuario
     */
    private function destino(?array $usuario): string
    {
        return ($usuario !== null && $usuario['operacional']) ? '/associados' : '/portal';
    }

    public function sair(ServerRequestInterface $request): ResponseInterface
    {
        $this->auth->sair();

        return $this->redirecionar('/entrar');
    }

    private function redirecionar(string $destino): ResponseInterface
    {
        return $this->psr17->createResponse(302)->withHeader('Location', $destino);
    }
}
