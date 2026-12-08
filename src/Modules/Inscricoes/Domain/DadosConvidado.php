<?php

declare(strict_types=1);

namespace Clube\Modules\Inscricoes\Domain;

use Clube\Shared\Email;
use Clube\Shared\NomeDePessoa;
use Clube\Shared\Telefone;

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

    /**
     * A partir do que a pessoa informou: confere e padroniza cada dado. O construtor
     * fica para remontar o que já está gravado.
     */
    public static function informado(string $nome, ?string $email, ?string $telefone): self
    {
        return new self(
            (new NomeDePessoa($nome))->valor(),
            Email::opcional($email)?->valor(),
            Telefone::opcional($telefone)?->valor(),
        );
    }
}
