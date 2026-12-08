<?php

declare(strict_types=1);

namespace Clube\Modules\DesignSystem\Presentation;

use Twig\Environment;

final class DesignSystemController
{
    public function __construct(private readonly Environment $twig)
    {
    }

    public function index(): string
    {
        return $this->twig->render('design_system/index.html.twig');
    }
}
