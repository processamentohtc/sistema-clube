<?php

declare(strict_types=1);

namespace Clube\Modules\Inscricoes\Domain;

/**
 * Quem está por trás de uma inscrição, associado ou convidado, do mesmo jeito para a equipe.
 */
final readonly class PessoaInscrita
{
    public function __construct(
        public string $nome,
        public bool $convidado,
        public ?string $telefone = null,
        public ?string $email = null,
        public ?int $associadoId = null,
    ) {
    }

    public function tipo(): string
    {
        return $this->convidado ? 'Convidado' : 'Associado';
    }
}
