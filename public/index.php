<?php

declare(strict_types=1);

use Clube\Kernel\Application;
use Clube\Kernel\Http\HttpKernel;

// Servidor embutido do PHP (desenvolvimento): CSS, JavaScript e imagens saem direto do
// disco. Em produção, quem faz isso é o servidor web.
if (PHP_SAPI === 'cli-server') {
    $caminho = (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH);
    if (str_starts_with($caminho, '/assets/') && is_file(__DIR__ . $caminho)) {
        return false;
    }
}

require dirname(__DIR__) . '/vendor/autoload.php';

// Ponto de entrada único. Toda requisição web passa por aqui.
$app = Application::bootstrap(dirname(__DIR__));

/** @var HttpKernel $kernel */
$kernel = $app->get(HttpKernel::class);
$kernel->handleAndSend();
