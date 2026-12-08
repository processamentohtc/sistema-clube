<?php

declare(strict_types=1);

namespace Clube\Kernel\Http\Middleware;

use Nyholm\Psr7\Factory\Psr17Factory;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Proteção contra CSRF: toda ação que altera dados precisa ter partido de uma
 * página DESTE site. Vale para todas as rotas, sem o formulário ter de lembrar
 * de nada. Ver ADR 0005.
 *
 * O navegador informa a origem em cabeçalhos que uma página alheia não consegue
 * falsificar: Sec-Fetch-Site (HTTPS e localhost) e, na falta dele, Origin ou
 * Referer comparados ao endereço do site. Sem nenhum deles, nega.
 *
 * Passam direto: leituras; chamadas com token Bearer (outro site não consegue
 * enviá-lo); e rotas declaradas com 'origem_externa', que recebem máquinas e se
 * protegem por outro meio (ex.: aviso assinado do provedor de pagamento).
 */
final class VerificarOrigem implements MiddlewareInterface
{
    private const array METODOS_DE_LEITURA = ['GET', 'HEAD', 'OPTIONS'];

    public function __construct(private readonly Psr17Factory $psr17)
    {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        if ($this->dispensada($request) || $this->partiuDesteSite($request)) {
            return $handler->handle($request);
        }

        $resposta = $this->psr17->createResponse(403)
            ->withHeader('Content-Type', 'text/html; charset=utf-8');
        $resposta->getBody()->write(
            'Por segurança, esta ação não foi concluída. Volte à página do clube, recarregue-a e tente novamente.'
        );

        return $resposta;
    }

    private function dispensada(ServerRequestInterface $request): bool
    {
        if (in_array($request->getMethod(), self::METODOS_DE_LEITURA, true)) {
            return true;
        }

        $rota = $request->getAttribute('route');
        if (is_array($rota) && ($rota['opts']['origem_externa'] ?? false) === true) {
            return true;
        }

        return preg_match('/^Bearer\s+\S/i', $request->getHeaderLine('Authorization')) === 1;
    }

    private function partiuDesteSite(ServerRequestInterface $request): bool
    {
        $site = $request->getHeaderLine('Sec-Fetch-Site');
        if ($site !== '') {
            // 'none' = a própria pessoa iniciou (ex.: recarregar a página).
            return $site === 'same-origin' || $site === 'none';
        }

        $origem = $request->getHeaderLine('Origin') ?: $request->getHeaderLine('Referer');
        $partes = parse_url($origem);
        if (!is_array($partes) || !isset($partes['host'])) {
            return false;
        }

        $endereco = $partes['host'] . (isset($partes['port']) ? ':' . $partes['port'] : '');

        // O PSR-7 repete o Host (um derivado da URI, outro recebido): vale o recebido.
        $hosts = $request->getHeader('Host');

        return strcasecmp($endereco, (string) end($hosts)) === 0;
    }
}
