<?php

declare(strict_types=1);

namespace Clube\Modules\Associados\Domain;

use Clube\Shared\Cpf;

/**
 * Agregado Associado (titular): centro do cadastro. Protege suas invariantes
 * (nome não-vazio; CPF é um objeto de valor válido) e agrega dependentes.
 */
final class Associado
{
    /** @var list<Dependente> */
    private array $dependentes = [];

    public function __construct(
        private ?int $id,
        private string $nome,
        private readonly Cpf $cpf,
        private ?string $email = null,
        private ?string $telefone = null,
        private ?int $categoriaId = null,
        private SituacaoAssociado $situacao = SituacaoAssociado::Ativo,
        private ?\DateTimeImmutable $consentimentoEm = null,
    ) {
        $nome = trim($nome);
        if ($nome === '') {
            throw new \DomainException('O nome do associado é obrigatório.');
        }
        $this->nome = $nome;
    }

    public function id(): ?int
    {
        return $this->id;
    }

    public function defineId(int $id): void
    {
        $this->id = $id;
    }

    public function nome(): string
    {
        return $this->nome;
    }

    public function cpf(): Cpf
    {
        return $this->cpf;
    }

    public function email(): ?string
    {
        return $this->email;
    }

    public function telefone(): ?string
    {
        return $this->telefone;
    }

    public function categoriaId(): ?int
    {
        return $this->categoriaId;
    }

    public function situacao(): SituacaoAssociado
    {
        return $this->situacao;
    }

    /**
     * Momento em que o consentimento LGPD foi registrado, ou null.
     */
    public function consentimentoEm(): ?\DateTimeImmutable
    {
        return $this->consentimentoEm;
    }

    public function adicionarDependente(Dependente $dependente): void
    {
        $this->dependentes[] = $dependente;
    }

    /**
     * @return list<Dependente>
     */
    public function dependentes(): array
    {
        return $this->dependentes;
    }

    /**
     * O cadastro como as pessoas leem, para a auditoria comparar o antes e o depois. CPF só
     * mascarado.
     *
     * @return array<string,?string>
     */
    public function paraAuditoria(?string $categoria): array
    {
        return [
            'Nome' => $this->nome,
            'CPF' => $this->cpf->mascarado(),
            'E-mail' => $this->email,
            'Telefone' => $this->telefone,
            'Categoria' => $categoria,
            'Situação' => $this->situacao->rotulo(),
            'Dependentes' => implode(', ', array_map(
                static fn (Dependente $d): string => $d->nome . ($d->parentesco === null || $d->parentesco === '' ? '' : ' (' . $d->parentesco . ')'),
                $this->dependentes(),
            )),
        ];
    }
}
