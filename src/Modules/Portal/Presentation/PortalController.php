<?php

declare(strict_types=1);

namespace Clube\Modules\Portal\Presentation;

use Clube\Modules\Associados\Domain\AssociadoRepository;
use Clube\Modules\Associados\Domain\CategoriaRepository;
use Nyholm\Psr7\Factory\Psr17Factory;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Twig\Environment;

/**
 * Painel do associado. Escopo por dono: usa SEMPRE o associado vinculado ao
 * usuário logado — nunca um id vindo da URL. Jamais acessa a área interna.
 */
final class PortalController
{
    public function __construct(
        private readonly Environment $twig,
        private readonly AssociadoRepository $associados,
        private readonly CategoriaRepository $categorias,
        private readonly Psr17Factory $psr17,
    ) {
    }

    public function painel(ServerRequestInterface $request): string|ResponseInterface
    {
        /** @var array<string,mixed>|null $user */
        $user = $request->getAttribute('user');
        $associadoId = is_array($user) ? ($user['associado_id'] ?? null) : null;

        if (!is_int($associadoId)) {
            return $this->redirecionar('/entrar');
        }

        $associado = $this->associados->porId($associadoId);
        if ($associado === null) {
            $resposta = $this->psr17->createResponse(404)
                ->withHeader('Content-Type', 'text/html; charset=utf-8');
            $resposta->getBody()->write('Cadastro não encontrado.');

            return $resposta;
        }

        $categoria = $associado->categoriaId() !== null
            ? $this->categorias->porId($associado->categoriaId())
            : null;

        return $this->twig->render('portal/painel.html.twig', [
            'a' => $associado,
            'categoria' => $categoria?->nome,
            'usuario' => $user,
        ]);
    }

    private function redirecionar(string $destino): ResponseInterface
    {
        return $this->psr17->createResponse(302)->withHeader('Location', $destino);
    }
}
