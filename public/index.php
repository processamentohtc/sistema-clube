<?php

declare(strict_types=1);

use Clube\Kernel\Application;
use Clube\Kernel\Http\HttpKernel;

require dirname(__DIR__) . '/vendor/autoload.php';

// Ponto de entrada único. Toda requisição web passa por aqui.
$app = Application::bootstrap(dirname(__DIR__));

/** @var HttpKernel $kernel */
$kernel = $app->get(HttpKernel::class);
$kernel->handleAndSend();
