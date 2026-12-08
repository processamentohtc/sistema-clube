<?php

declare(strict_types=1);

namespace Clube\Modules\Identidade\Presentation;

use Clube\Kernel\Auth\SessionAuth;
use Clube\Kernel\Entrada\Entrada;
use Clube\Kernel\Entrada\EntradaInvalida;
use Clube\Kernel\Entrada\Leitor;
use Clube\Modules\Identidade\Application\Entrar;
use Nyholm\Psr7\Factory\Psr17Factory;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Twig\Environment;

final class LoginController
{
    public function __construct(
        private readonly Environment $twig,
        private readonly SessionAuth $auth,
        private readonly Entrar $entrar,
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
        try {
            [$email, $senha] = Entrada::doFormulario($request)->ler(static fn (Leitor $l): array => [
                $l->texto('email', 'E-mail', 254),
                $l->segredo('senha', 'Senha'),
            ]);
        } catch (EntradaInvalida) {
            [$email, $senha] = ['', '']; // a resposta é a mesma de dados incorretos
        }

        $resultado = $this->entrar->executar($email, $senha);
        if ($resultado->aceita) {
            return $this->redirecionar($this->destino($this->auth->usuarioAtual()));
        }

        if ($resultado->aguardarSegundos > 0) {
            return $this->bloqueado($resultado->aguardarSegundos);
        }

        return $this->twig->render('identidade/entrar.html.twig', [
            'erro' => 'E-mail ou senha incorretos.',
        ]);
    }

    private function bloqueado(int $segundos): ResponseInterface
    {
        $minutos = (int) ceil($segundos / 60);
        $resposta = $this->psr17->createResponse(429)
            ->withHeader('Content-Type', 'text/html; charset=utf-8')
            ->withHeader('Retry-After', (string) $segundos);
        $resposta->getBody()->write($this->twig->render('identidade/entrar.html.twig', [
            'erro' => sprintf(
                'Foram muitas tentativas. Por segurança, aguarde %s e tente novamente. '
                . 'Se não lembra a senha, procure a secretaria.',
                $minutos === 1 ? '1 minuto' : $minutos . ' minutos',
            ),
        ]));

        return $resposta;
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
