<?php

declare(strict_types=1);

namespace Clube\Kernel\Http\Middleware;

use Clube\Kernel\Config\Config;
use Clube\Kernel\Http\IpDoCliente;
use Clube\Kernel\Http\PaginaDeErro;
use Clube\Kernel\Http\Rede;
use Clube\Kernel\Rbac\AccessControl;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Autorização com NEGAR POR PADRÃO e separação por área.
 *
 * Ordem (ver doc 08):
 *  1. rota 'public' => passa;
 *  2. sem usuário => 401;
 *  3. área 'portal' => exige usuário de portal (vinculado a um associado);
 *  4. área 'conta' => qualquer pessoa que entrou (não vale token de máquina);
 *  5. área 'interno' (padrão) ou 'api' => exige ACESSO OPERACIONAL e, se
 *     declarada, a permissão específica no motor central (RBAC);
 *  6. com APP_REDE_INTERNA preenchida, a área interna só abre dessas redes;
 *  7. na dúvida, nega.
 *
 * A recusa é a tela padrão ou, em /api/, a mesma mensagem em JSON.
 */
final class Authorize implements MiddlewareInterface
{
    public function __construct(
        private readonly AccessControl $rbac,
        private readonly PaginaDeErro $erros,
        private readonly Config $config,
        private readonly IpDoCliente $ip,
    ) {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        /** @var array<string,mixed>|null $route */
        $route = $request->getAttribute('route');
        /** @var array<string,mixed> $opts */
        $opts = is_array($route) ? ($route['opts'] ?? []) : [];

        if (($opts['public'] ?? false) === true) {
            return $handler->handle($request);
        }

        $area = $opts['area'] ?? 'interno';

        /** @var array<string,mixed>|null $user */
        $user = $request->getAttribute('user');
        if ($user === null) {
            return $this->erros->responder($request, 401, $request->getMethod() === 'GET'
                ? 'Esta parte é só para quem tem acesso. Se você já tinha entrado, sua sessão terminou por segurança.'
                : 'Sua sessão terminou por segurança, e nada foi alterado. Entre e tente novamente.');
        }

        if ($area === 'portal') {
            if (($user['associado_id'] ?? null) === null) {
                return $this->erros->responder($request, 403, 'Esta área é exclusiva dos associados.');
            }

            return $handler->handle($request);
        }

        // A própria conta: qualquer pessoa que entrou, mas nunca uma máquina com token.
        if ($area === 'conta') {
            return $request->getAttribute('por_token') === true
                ? $this->erros->responder($request, 403, 'Área exclusiva para pessoas.')
                : $handler->handle($request);
        }

        // Área interna/api: exige acesso operacional (barra usuários de portal).
        if (($user['operacional'] ?? false) !== true) {
            return $this->erros->responder($request, 403, 'Esta área é exclusiva da equipe do clube.');
        }

        $rede = new Rede((string) $this->config->get('app.rede_interna', ''));
        if ($area === 'interno' && !$rede->vazia() && !$rede->contem($this->ip->de($request))) {
            return $this->erros->responder($request, 403, 'A área da equipe só abre na rede do clube. Conecte-se a ela e tente novamente.');
        }

        $permission = $opts['permission'] ?? null;
        if (is_string($permission) && !$this->rbac->allows($user, $permission)) {
            return $this->erros->responder($request, 403, 'Seu perfil não permite esta ação. Se precisar dela, fale com a administração.');
        }

        return $handler->handle($request);
    }
}
