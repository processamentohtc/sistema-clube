<?php

declare(strict_types=1);

namespace Clube\Kernel\Entrada;

/**
 * Algum campo não passou. É uma DomainException para o controller tratar do mesmo
 * jeito que uma regra de negócio: mostrar o formulário de novo, com a explicação.
 */
final class EntradaInvalida extends \DomainException
{
    /**
     * @param non-empty-array<string,string> $erros campo => mensagem para a pessoa
     */
    public function __construct(public readonly array $erros)
    {
        parent::__construct(
            count($erros) === 1 ? reset($erros) : 'Alguns campos precisam de atenção. Veja as indicações abaixo.'
        );
    }
}
