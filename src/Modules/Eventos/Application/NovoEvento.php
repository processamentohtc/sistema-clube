<?php

declare(strict_types=1);

namespace Clube\Modules\Eventos\Application;

/**
 * Dados de entrada para criar um evento (valores crus do formulário). A
 * validação e a conversão para objetos de valor acontecem no caso de uso.
 */
final readonly class NovoEvento
{
    public function __construct(
        public string $titulo,
        public string $inicioEm,
        public string $taxaAssociado = '',
        public string $taxaConvidado = '',
        public ?string $descricao = null,
        public ?string $local = null,
        public ?string $inscricoesAte = null,
        public ?int $vagas = null,
        public string $situacao = 'rascunho',
    ) {
    }
}
