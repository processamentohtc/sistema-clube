<?php

declare(strict_types=1);

namespace Clube\Modules\Hello\Presentation;

use Psr\Http\Message\ServerRequestInterface;
use Twig\Environment;

/**
 * Controller de apresentação: recebe a requisição, usa o domínio (aqui,
 * nenhum ainda) e devolve a tela renderizada. Fino de propósito.
 */
final class HelloController
{
    public function __construct(private readonly Environment $twig)
    {
    }

    /**
     * @param array<string,string> $vars
     */
    public function index(ServerRequestInterface $request, array $vars): string
    {
        return $this->twig->render('@Hello/ola.html.twig', [
            'nome' => $vars['nome'] ?? null,
        ]);
    }
}
