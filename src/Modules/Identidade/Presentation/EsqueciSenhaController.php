<?php

declare(strict_types=1);

namespace Clube\Modules\Identidade\Presentation;

use Clube\Kernel\Entrada\Aceito;
use Clube\Kernel\Entrada\Entrada;
use Clube\Kernel\Entrada\Leitor;
use Clube\Modules\Identidade\Application\PedirSenhaNova;
use Clube\Shared\Email;
use Nyholm\Psr7\Factory\Psr17Factory;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Twig\Environment;

final class EsqueciSenhaController
{
    public function __construct(
        private readonly Environment $twig,
        private readonly PedirSenhaNova $pedir,
        private readonly Psr17Factory $psr17,
    ) {
    }

    public function mostrar(ServerRequestInterface $request): string
    {
        return $this->tela([]);
    }

    public function enviar(ServerRequestInterface $request): string|ResponseInterface
    {
        $entrada = Entrada::doFormulario($request);
        try {
            $this->pedir->executar($entrada->ler(
                static fn (Leitor $l): string => $l->texto('email', 'E-mail', 254, new Aceito(static fn (string $v): Email => new Email($v)))
            ));
        } catch (\DomainException $e) {
            return $this->tela($entrada->valores(), $e->getMessage(), $entrada->erros());
        }

        return $this->psr17->createResponse(303)->withHeader('Location', '/esqueci/enviado');
    }

    public function enviado(ServerRequestInterface $request): string
    {
        return $this->twig->render('@Identidade/esqueci_enviado.html.twig');
    }

    /**
     * @param array<string,mixed> $valores
     * @param array<string,string> $erros
     */
    private function tela(array $valores, ?string $erro = null, array $erros = []): string
    {
        return $this->twig->render('@Identidade/esqueci.html.twig', ['valores' => $valores, 'erro' => $erro, 'erros' => $erros]);
    }
}
