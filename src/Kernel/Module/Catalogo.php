<?php

declare(strict_types=1);

namespace Clube\Kernel\Module;

use Clube\Kernel\Config\Config;

/**
 * Os módulos INSTALADOS: cada pasta de src/Modules com a sua classe <Nome>Module.
 */
final class Catalogo
{
    /** @var array<string,Modulo>|null pasta => módulo */
    private ?array $modulos = null;

    public function __construct(private readonly Config $config)
    {
    }

    /**
     * @return list<Modulo> em ordem alfabética
     */
    public function instalados(): array
    {
        return array_values($this->porPasta());
    }

    /**
     * Pastas de migrations: a base antiga, a do núcleo e a de cada módulo.
     *
     * @return list<string>
     */
    public function migrations(): array
    {
        return [
            $this->config->basePath . '/database/migrations',
            dirname(__DIR__) . '/Database/migrations',
            ...array_values($this->subpastas('migrations')),
        ];
    }

    /**
     * @return array<string,string> módulo => pasta das telas, usadas como "@Setores/lista.html.twig"
     */
    public function telas(): array
    {
        return $this->subpastas('telas');
    }

    /**
     * @return array<string,string>
     */
    private function subpastas(string $nome): array
    {
        $pastas = [];
        foreach ($this->porPasta() as $pasta => $modulo) {
            if (is_dir($pasta . '/' . $nome)) {
                $pastas[$modulo->nome()] = $pasta . '/' . $nome;
            }
        }

        return $pastas;
    }

    /**
     * @return array<string,Modulo>
     */
    private function porPasta(): array
    {
        if ($this->modulos !== null) {
            return $this->modulos;
        }

        $this->modulos = [];
        // Os testes do gerador acrescentam uma pasta temporária; o normal é só src/Modules.
        foreach ((array) $this->config->get('app.pastas_de_modulos', [$this->config->basePath . '/src/Modules']) as $raiz) {
            foreach (glob($raiz . '/*', GLOB_ONLYDIR) ?: [] as $pasta) {
                $classe = sprintf('Clube\\Modules\\%1$s\\%1$sModule', basename($pasta));
                if (!is_subclass_of($classe, Modulo::class)) {
                    throw new \LogicException(sprintf('A pasta %s precisa ter a classe %s, que estende Modulo.', $pasta, $classe));
                }
                $this->modulos[$pasta] = new $classe();
            }
        }

        return $this->modulos;
    }
}
