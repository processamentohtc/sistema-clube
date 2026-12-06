<?php

declare(strict_types=1);

namespace Clube\Modules\Api\Presentation;

use Clube\Modules\Associados\Domain\Associado;
use Clube\Modules\Associados\Domain\AssociadoRepository;
use Clube\Modules\Associados\Domain\CategoriaRepository;
use Nyholm\Psr7\Factory\Psr17Factory;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * API de leitura de associados (JSON). Reaproveita o domínio de Associados;
 * é só uma apresentação em JSON para integração. Protegida por token Bearer
 * + RBAC na área 'api' (ver ApiModule).
 */
final class AssociadosApiController
{
    public function __construct(
        private readonly AssociadoRepository $associados,
        private readonly CategoriaRepository $categorias,
        private readonly Psr17Factory $psr17,
    ) {
    }

    public function index(ServerRequestInterface $request): ResponseInterface
    {
        // Lista é resumida (sem dependentes); o detalhe traz o cadastro completo.
        $dados = array_map(
            fn (Associado $a): array => $this->serializar($a, false),
            $this->associados->todos(),
        );

        return $this->json(200, ['dados' => $dados]);
    }

    /**
     * @param array<string,string> $vars
     */
    public function ver(ServerRequestInterface $request, array $vars): ResponseInterface
    {
        $associado = $this->associados->porId((int) $vars['id']);
        if ($associado === null) {
            return $this->json(404, ['erro' => 'Associado não encontrado.']);
        }

        return $this->json(200, ['dados' => $this->serializar($associado, true)]);
    }

    /**
     * @return array<string,mixed>
     */
    private function serializar(Associado $a, bool $incluirDependentes): array
    {
        $categoria = $a->categoriaId() !== null ? $this->categorias->porId($a->categoriaId()) : null;

        $dados = [
            'id' => $a->id(),
            'nome' => $a->nome(),
            'cpf' => ['valor' => $a->cpf()->valor(), 'formatado' => $a->cpf()->formatado()],
            'email' => $a->email(),
            'telefone' => $a->telefone(),
            'categoria' => $categoria !== null ? ['id' => $categoria->id, 'nome' => $categoria->nome] : null,
            'situacao' => ['codigo' => $a->situacao()->value, 'rotulo' => $a->situacao()->rotulo()],
        ];

        if ($incluirDependentes) {
            $dependentes = [];
            foreach ($a->dependentes() as $d) {
                $dependentes[] = ['nome' => $d->nome, 'parentesco' => $d->parentesco];
            }
            $dados['dependentes'] = $dependentes;
        }

        return $dados;
    }

    /**
     * @param array<string,mixed> $corpo
     */
    private function json(int $status, array $corpo): ResponseInterface
    {
        $response = $this->psr17->createResponse($status)
            ->withHeader('Content-Type', 'application/json; charset=utf-8');
        $response->getBody()->write((string) json_encode($corpo, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

        return $response;
    }
}
