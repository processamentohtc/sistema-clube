<?php

declare(strict_types=1);

namespace Clube\Modules\Setores\Domain;

/**
 * Uma parte do clube com equipe própria. Os responsáveis entram quando o clube os definir.
 */
final class Setor
{
    public const int NOME_MAXIMO = 120;

    public function __construct(
        private readonly ?int $id,
        private string $nome,
    ) {
        $this->nome = trim($nome);
        if ($this->nome === '') {
            throw new \DomainException('Informe o nome do setor.');
        }
        if (mb_strlen($this->nome) > self::NOME_MAXIMO) {
            throw new \DomainException('O nome do setor é comprido demais.');
        }
    }

    public function id(): ?int
    {
        return $this->id;
    }

    public function nome(): string
    {
        return $this->nome;
    }

    /**
     * Todos os campos, como as pessoas leem. A auditoria compara o antes e o depois.
     *
     * @return array<string,?string>
     */
    public function paraAuditoria(): array
    {
        return ['Nome' => $this->nome];
    }
}
