<?php

declare(strict_types=1);

use Clube\Kernel\Application;
use Clube\Kernel\Http\HttpKernel;
use Nyholm\Psr7\ServerRequest;

require dirname(__DIR__) . '/vendor/autoload.php';

/**
 * Smoke test: sobe a aplicação e processa requisições sintéticas,
 * sem precisar de servidor web. Serve para verificar o core de ponta a ponta.
 */
$app = Application::bootstrap(dirname(__DIR__));
/** @var HttpKernel $kernel */
$kernel = $app->get(HttpKernel::class);

$casos = [
    ['GET', '/'],
    ['GET', '/hello/Mundo'],
    ['GET', '/eventos'], // lê o banco configurado (rode antes: composer preparar)
    ['GET', '/rota-inexistente'],
];

$falhou = false;
foreach ($casos as [$metodo, $caminho]) {
    $resposta = $kernel->handle(new ServerRequest($metodo, $caminho));
    $status = $resposta->getStatusCode();
    $corpo = trim((string) $resposta->getBody());
    $resumo = mb_substr(preg_replace('/\s+/', ' ', strip_tags($corpo)) ?? '', 0, 70);
    printf("%-4s %-20s => %d  %s\n", $metodo, $caminho, $status, $resumo);

    $esperado = $caminho === '/rota-inexistente' ? 404 : 200;
    if ($status !== $esperado) {
        $falhou = true;
    }
}

echo $falhou ? "\nSMOKE: FALHOU\n" : "\nSMOKE: OK\n";
exit($falhou ? 1 : 0);
