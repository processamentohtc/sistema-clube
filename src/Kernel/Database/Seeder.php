<?php

declare(strict_types=1);

namespace Clube\Kernel\Database;

use Clube\Kernel\Config\Config;
use Clube\Kernel\Module\Catalogo;
use Clube\Kernel\Module\DadosDeDemonstracao;
use Clube\Kernel\Rbac\PermissoesDosModulos;
use Psr\Container\ContainerInterface;

/**
 * Cria os dados de demonstração que cada módulo instalado oferece. Traz contas com senha
 * conhecida: recusa-se a rodar fora do desenvolvimento.
 */
final class Seeder
{
    public function __construct(
        private readonly Config $config,
        private readonly Catalogo $catalogo,
        private readonly PermissoesDosModulos $permissoes,
        private readonly ContainerInterface $container,
    ) {
    }

    /**
     * @return list<string>
     */
    public function run(): array
    {
        if (!in_array($this->config->get('app.env', 'production'), ['local', 'testing'], true)) {
            throw new \RuntimeException('Recusado: os dados de demonstração só existem com APP_ENV=local ou testing.');
        }

        $this->permissoes->sincronizar();

        $demonstracoes = [];
        foreach ($this->catalogo->instalados() as $modulo) {
            $classe = $modulo->demonstracao();
            if ($classe !== null) {
                $demonstracoes[] = $this->container->get($classe);
            }
        }
        usort($demonstracoes, static fn (DadosDeDemonstracao $a, DadosDeDemonstracao $b): int => $a->ordem() <=> $b->ordem());

        return array_map(static fn (DadosDeDemonstracao $d): string => $d->criar(), $demonstracoes);
    }
}
