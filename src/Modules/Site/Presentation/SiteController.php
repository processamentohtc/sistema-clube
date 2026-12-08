<?php

declare(strict_types=1);

namespace Clube\Modules\Site\Presentation;

use Clube\Kernel\Support\Navegacao;
use Nyholm\Psr7\Factory\Psr17Factory;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Twig\Environment;

/**
 * Páginas públicas institucionais.
 */
final class SiteController
{
    public function __construct(
        private readonly Environment $twig,
        private readonly Navegacao $navegacao,
        private readonly Psr17Factory $psr17,
    ) {
    }

    /**
     * Quem já entrou vai direto para a própria área.
     */
    public function inicio(ServerRequestInterface $request): string|ResponseInterface
    {
        $usuario = $request->getAttribute('user');

        return is_array($usuario)
            ? $this->psr17->createResponse(302)->withHeader('Location', $this->navegacao->inicioDe($usuario))
            : $this->twig->render('@Site/inicio.html.twig');
    }

    public function privacidade(ServerRequestInterface $request): string
    {
        return $this->twig->render('@Site/privacidade.html.twig');
    }
}
