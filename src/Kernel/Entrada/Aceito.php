<?php

declare(strict_types=1);

namespace Clube\Kernel\Entrada;

/**
 * O valor serve se o objeto de valor o aceitar. Assim a regra mora em um só lugar
 * (o domínio) e o formulário mostra a mensagem dela no campo certo:
 *
 *     $l->texto('cpf', 'CPF', 20, new Aceito(static fn (string $v): Cpf => new Cpf($v)))
 */
final readonly class Aceito implements Regra
{
    /**
     * @param \Closure(string): mixed $criar
     */
    public function __construct(private \Closure $criar)
    {
    }

    public function conferir(string $valor): ?string
    {
        try {
            ($this->criar)($valor);

            return null;
        } catch (\InvalidArgumentException | \DomainException $e) {
            return $e->getMessage();
        }
    }
}
