<?php

declare(strict_types=1);

namespace Clube\Modules\Associados\Application;

/**
 * DTO de entrada do cadastro de associado. Dados brutos da requisição,
 * ainda não validados como domínio.
 */
final readonly class NovoAssociado
{
    /**
     * @param list<array{nome:string, parentesco?:?string, nascimento?:?string}> $dependentes
     */
    public function __construct(
        public string $nome,
        public string $cpf,
        public ?string $email,
        public ?string $telefone,
        public ?int $categoriaId,
        public array $dependentes = [],
        public bool $consentimentoLgpd = false,
    ) {
    }
}
