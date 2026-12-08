<?php

declare(strict_types=1);

namespace Clube\Kernel\Http;

use Clube\Kernel\Entrada\CaminhoInterno;
use Nyholm\Psr7\Factory\Psr17Factory;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Twig\Environment;

/**
 * A única resposta de recusa do sistema: diz o que houve e oferece um caminho. Para a
 * API, a mesma mensagem em JSON. Um controller não a usa: lança NaoEncontrado.
 */
final class PaginaDeErro
{
    private const array TITULOS = [
        401 => 'Entre para continuar',
        403 => 'Acesso não permitido',
        404 => 'Não encontramos esta página',
        413 => 'Conteúdo grande demais',
        500 => 'Algo não funcionou',
    ];

    public function __construct(
        private readonly Environment $twig,
        private readonly Psr17Factory $psr17,
    ) {
    }

    public function responder(ServerRequestInterface $request, int $status, string $mensagem): ResponseInterface
    {
        $api = str_starts_with($request->getUri()->getPath(), '/api/');
        $resposta = $this->psr17->createResponse($status)
            ->withHeader('Content-Type', ($api ? 'application/json' : 'text/html') . '; charset=utf-8');
        $resposta->getBody()->write($api
            ? (string) json_encode(['erro' => $mensagem], JSON_UNESCAPED_UNICODE)
            : $this->tela($request, $status, $mensagem));

        return $resposta;
    }

    private function tela(ServerRequestInterface $request, int $status, string $mensagem): string
    {
        $caminho = $request->getUri()->getPath();

        try {
            return $this->twig->render('erro.html.twig', [
                'titulo' => self::TITULOS[$status] ?? 'Não foi possível continuar',
                'mensagem' => $mensagem,
                'entrar' => $status === 401,
                // Depois de entrar, a pessoa volta para a tela que queria abrir.
                'para' => $request->getMethod() === 'GET' && CaminhoInterno::valido($caminho) ? $caminho : null,
            ]);
        } catch (\Throwable) {
            return htmlspecialchars($mensagem, ENT_QUOTES); // a própria tela falhou: ao menos a frase chega
        }
    }
}
