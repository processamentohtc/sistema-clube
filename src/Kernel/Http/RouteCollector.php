<?php

declare(strict_types=1);

namespace Clube\Kernel\Http;

/**
 * Acumula as rotas declaradas pelos módulos. Cada rota tem um handler
 * ([Controller::class, 'metodo'] ou callable) e opções:
 *
 * - 'public', 'permission', 'area', 'origem_externa': quem pode usar (middleware Authorize);
 * - 'auditoria' => [operação, frase]: como o acesso aparece na trilha. Toda rota tem a sua:
 *   ['Consulta', 'Consultou a lista de setores.']. Abrir uma tela só vai para a trilha se a
 *   operação terminar em "dados pessoais" ('Consulta de dados pessoais') ou se for recusada;
 *   com {id} no endereço, diga também de que é o registro, com o mesmo nome do {@see \Clube\Kernel\Events\Fato}:
 *   ['Consulta de dados pessoais', 'Consultou a ficha de um associado.', 'Associado'];
 * - 'endereco_secreto' => true: quem conhece o endereço entra (convite, comprovante, link de
 *   senha). A trilha guarda só o modelo da rota, nunca o endereço aberto.
 *
 * @phpstan-type Rota array{method:string, path:string, handler:mixed, opts:array<string,mixed>, modulo:?string}
 */
final class RouteCollector
{
    /** @var list<Rota> */
    private array $routes = [];

    private ?string $modulo = null;

    /**
     * De quem são as próximas rotas. Só o ModuleManager chama.
     */
    public function doModulo(?string $nome): void
    {
        $this->modulo = $nome;
    }

    /**
     * @param array{0:class-string,1:string}|callable $handler
     * @param array<string,mixed> $opts
     */
    public function add(string $method, string $path, array|callable $handler, array $opts = []): void
    {
        $this->routes[] = [
            'method' => strtoupper($method),
            'path' => $path,
            'handler' => $handler,
            'opts' => $opts,
            'modulo' => $this->modulo,
        ];
    }

    /**
     * @param array{0:class-string,1:string}|callable $handler
     * @param array<string,mixed> $opts
     */
    public function get(string $path, array|callable $handler, array $opts = []): void
    {
        $this->add('GET', $path, $handler, $opts);
    }

    /**
     * @param array{0:class-string,1:string}|callable $handler
     * @param array<string,mixed> $opts
     */
    public function post(string $path, array|callable $handler, array $opts = []): void
    {
        $this->add('POST', $path, $handler, $opts);
    }

    /**
     * @param array{0:class-string,1:string}|callable $handler
     * @param array<string,mixed> $opts
     */
    public function put(string $path, array|callable $handler, array $opts = []): void
    {
        $this->add('PUT', $path, $handler, $opts);
    }

    /**
     * @param array{0:class-string,1:string}|callable $handler
     * @param array<string,mixed> $opts
     */
    public function delete(string $path, array|callable $handler, array $opts = []): void
    {
        $this->add('DELETE', $path, $handler, $opts);
    }

    /**
     * @return list<Rota>
     */
    public function all(): array
    {
        return $this->routes;
    }
}
