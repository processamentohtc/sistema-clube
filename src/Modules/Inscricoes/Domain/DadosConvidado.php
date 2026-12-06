<?php

declare(strict_types=1);

namespace Clube\Modules\Inscricoes\Domain;

/**
 * Objeto de valor com os dados de um convidado (sem conta) coletados no
 * formulário público de inscrição por token. Nome é obrigatório; contato é
 * opcional. Esses dados são pessoais (LGPD) — coletados com consentimento.
 */
final readonly class DadosConvidado
{
    public string $nome;

    public function __construct(
        string $nome,
        public ?string $email = null,
        public ?string $telefone = null,
    ) {
        $nome = trim($nome);
        if ($nome === '') {
            throw new \DomainException('Informe o nome do convidado.');
        }
        $this->nome = $nome;
    }
}
