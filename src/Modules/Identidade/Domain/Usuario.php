<?php

declare(strict_types=1);

namespace Clube\Modules\Identidade\Domain;

use Clube\Shared\Email;
use Clube\Shared\NomeDePessoa;

/**
 * A conta de uma pessoa: da equipe, com papéis, ou de um associado, que só entra no portal.
 */
final readonly class Usuario
{
    public string $nome;
    public string $email;

    /**
     * @param bool $administrador pode tudo, em qualquer módulo
     * @param int|null $associadoId dono da conta do portal; nulo para a equipe
     * @param list<int> $papeis ids dos papéis, sem contar o de administrador
     */
    public function __construct(
        public ?int $id,
        string $nome,
        string $email,
        public bool $administrador = false,
        public ?int $associadoId = null,
        public bool $ativo = true,
        public array $papeis = [],
    ) {
        $this->nome = (new NomeDePessoa($nome))->valor();
        $this->email = (new Email($email))->valor();
        if ($associadoId !== null && ($administrador || $papeis !== [])) {
            throw new \DomainException('A conta de um associado não recebe acesso à área da equipe.');
        }
    }

    public function daEquipe(): bool
    {
        return $this->associadoId === null;
    }

    public function comAdministrador(bool $administrador): self
    {
        return new self($this->id, $this->nome, $this->email, $administrador, $this->associadoId, $this->ativo, $this->papeis);
    }

    public function comSituacao(bool $ativo): self
    {
        return new self($this->id, $this->nome, $this->email, $this->administrador, $this->associadoId, $ativo, $this->papeis);
    }
}
