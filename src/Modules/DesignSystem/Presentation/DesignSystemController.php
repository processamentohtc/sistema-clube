<?php

declare(strict_types=1);

namespace Clube\Modules\DesignSystem\Presentation;

use Clube\Shared\Pagina;
use Twig\Environment;

final class DesignSystemController
{
    public function __construct(private readonly Environment $twig)
    {
    }

    public function index(): string
    {
        return $this->twig->render('@DesignSystem/index.html.twig', ['pagina' => new Pagina([], 2, 50)]);
    }
}
