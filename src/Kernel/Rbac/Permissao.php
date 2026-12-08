<?php

declare(strict_types=1);

namespace Clube\Kernel\Rbac;

/**
 * Uma permissão declarada por um módulo.
 */
final readonly class Permissao
{
    /**
     * @param string $nome "modulo.acao", como setores.editar
     * @param string $descricao o que ela permite, como a pessoa lê: "Editar setores"
     * @param list<Papel> $papeis quem a recebe quando ela nasce. Vazio: só o administrador, que
     *                            pode tudo. Depois, quem decide é o clube, e isto não é reaplicado.
     */
    public function __construct(
        public string $nome,
        public string $descricao,
        public array $papeis = [],
    ) {
    }
}
