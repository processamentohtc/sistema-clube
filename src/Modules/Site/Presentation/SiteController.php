<?php

declare(strict_types=1);

namespace Clube\Modules\Site\Presentation;

use Psr\Http\Message\ServerRequestInterface;
use Twig\Environment;

/**
 * Páginas públicas institucionais.
 */
final class SiteController
{
    public function __construct(private readonly Environment $twig)
    {
    }

    public function privacidade(ServerRequestInterface $request): string
    {
        return $this->twig->render('site/privacidade.html.twig');
    }
}
