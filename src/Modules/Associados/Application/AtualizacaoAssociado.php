<?php

declare(strict_types=1);

namespace Clube\Modules\Associados\Application;

/**
 * DTO de entrada da edição de associado. Dados brutos da requisição, ainda não
 * validados como domínio. Difere de NovoAssociado por carregar a situação.
 */
final readonly class AtualizacaoAssociado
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
        public string $situacao,
        public array $dependentes = [],
    ) {
    }
}
