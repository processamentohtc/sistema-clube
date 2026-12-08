<?php

declare(strict_types=1);

namespace Clube\Modules\Inscricoes\Domain;

use Clube\Shared\Dinheiro;

/**
 * Agregado Inscrição: liga um associado a um evento, com o valor da taxa
 * congelado no ato (snapshot) e a situação. O associado é nulo na inscrição de
 * convidado (sem conta).
 */
final class Inscricao
{
    public function __construct(
        private ?int $id,
        private readonly int $eventoId,
        private readonly ?int $associadoId,
        private readonly Dinheiro $valor,
        private SituacaoInscricao $situacao,
        private ?\DateTimeImmutable $criadoEm = null,
        private ?\DateTimeImmutable $canceladoEm = null,
        private ?DadosConvidado $convidado = null,
        private ?\DateTimeImmutable $consentimentoEm = null,
        private readonly ?string $codigo = null,
        private readonly ?\DateTimeImmutable $confirmadaPelaEquipeEm = null,
    ) {
    }

    public function id(): ?int
    {
        return $this->id;
    }

    public function defineId(int $id): void
    {
        $this->id = $id;
    }

    public function eventoId(): int
    {
        return $this->eventoId;
    }

    public function associadoId(): ?int
    {
        return $this->associadoId;
    }

    public function valor(): Dinheiro
    {
        return $this->valor;
    }

    public function situacao(): SituacaoInscricao
    {
        return $this->situacao;
    }

    public function criadoEm(): ?\DateTimeImmutable
    {
        return $this->criadoEm;
    }

    public function canceladoEm(): ?\DateTimeImmutable
    {
        return $this->canceladoEm;
    }

    public function convidado(): ?DadosConvidado
    {
        return $this->convidado;
    }

    public function consentimentoEm(): ?\DateTimeImmutable
    {
        return $this->consentimentoEm;
    }

    /**
     * Código do comprovante do convidado (endereço próprio e não adivinhável,
     * que faz o papel da conta que ele não tem). Nulo para associados.
     */
    public function codigo(): ?string
    {
        return $this->codigo;
    }

    /**
     * Quando a equipe confirmou, sem pagamento online. Nulo em todas as outras.
     */
    public function confirmadaPelaEquipeEm(): ?\DateTimeImmutable
    {
        return $this->confirmadaPelaEquipeEm;
    }

    /**
     * É uma inscrição de convidado (sem conta)?
     */
    public function ehConvidado(): bool
    {
        return $this->associadoId === null;
    }

    /**
     * Nome para exibição: do associado quem tem conta, senão do convidado.
     */
    public function nomeConvidado(): ?string
    {
        return $this->convidado?->nome;
    }

    /**
     * Pertence a este associado? Base do escopo por dono (nunca cancelar a de
     * outra pessoa).
     */
    public function pertenceA(int $associadoId): bool
    {
        return $this->associadoId === $associadoId;
    }
}
