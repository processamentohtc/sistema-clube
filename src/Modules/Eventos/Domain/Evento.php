<?php

declare(strict_types=1);

namespace Clube\Modules\Eventos\Domain;

use Clube\Shared\Dinheiro;

/**
 * Agregado Evento: uma oferta do clube (torneio, aulão, festa). Protege suas
 * invariantes (título obrigatório; vagas não-negativas) e carrega a taxa por
 * perfil (associado / convidado) como objeto de valor Dinheiro.
 */
final class Evento
{
    public function __construct(
        private ?int $id,
        private string $titulo,
        private \DateTimeImmutable $inicioEm,
        private readonly Dinheiro $taxaAssociado,
        private readonly Dinheiro $taxaConvidado,
        private ?string $descricao = null,
        private ?string $local = null,
        private ?\DateTimeImmutable $inscricoesAte = null,
        private ?int $vagas = null,
        private SituacaoEvento $situacao = SituacaoEvento::Rascunho,
        private ?string $tokenConvite = null,
    ) {
        $titulo = trim($titulo);
        if ($titulo === '') {
            throw new \DomainException('O título do evento é obrigatório.');
        }
        if ($vagas !== null && $vagas < 0) {
            throw new \DomainException('O número de vagas não pode ser negativo.');
        }
        $this->titulo = $titulo;
    }

    public function id(): ?int
    {
        return $this->id;
    }

    public function defineId(int $id): void
    {
        $this->id = $id;
    }

    public function titulo(): string
    {
        return $this->titulo;
    }

    public function inicioEm(): \DateTimeImmutable
    {
        return $this->inicioEm;
    }

    public function taxaAssociado(): Dinheiro
    {
        return $this->taxaAssociado;
    }

    public function taxaConvidado(): Dinheiro
    {
        return $this->taxaConvidado;
    }

    public function descricao(): ?string
    {
        return $this->descricao;
    }

    public function local(): ?string
    {
        return $this->local;
    }

    public function inscricoesAte(): ?\DateTimeImmutable
    {
        return $this->inscricoesAte;
    }

    public function vagas(): ?int
    {
        return $this->vagas;
    }

    public function situacao(): SituacaoEvento
    {
        return $this->situacao;
    }

    /**
     * Token do link público de convite (convidados), ou null se ainda não gerado.
     * Gerenciado fora do fluxo de edição do evento (ver EventoRepository).
     */
    public function tokenConvite(): ?string
    {
        return $this->tokenConvite;
    }

    /**
     * O dia do evento já terminou? Enquanto ele acontece, continua na agenda.
     */
    public function jaPassou(\DateTimeImmutable $agora): bool
    {
        return $this->inicioEm < $agora->setTimezone($this->inicioEm->getTimezone())->setTime(0, 0);
    }

    /**
     * Inscrições estão abertas? (publicado e dentro do prazo). Base para o
     * próximo incremento (módulo Inscrições).
     */
    public function inscricoesAbertas(\DateTimeImmutable $agora): bool
    {
        if (!$this->situacao->ehPublico()) {
            return false;
        }
        $limite = $this->inscricoesAte ?? $this->inicioEm;

        return $agora <= $limite;
    }

    public function publicado(): self
    {
        $publicado = clone $this;
        $publicado->situacao = SituacaoEvento::Publicado;

        return $publicado;
    }

    public function cancelado(): self
    {
        $cancelado = clone $this;
        $cancelado->situacao = SituacaoEvento::Cancelado;

        return $cancelado;
    }

    /**
     * O evento como as pessoas leem, para a auditoria comparar o antes e o depois.
     *
     * @return array<string,?string>
     */
    public function paraAuditoria(): array
    {
        return [
            'Título' => $this->titulo,
            'Descrição' => $this->descricao,
            'Local' => $this->local,
            'Início' => $this->inicioEm->format('d/m/Y H:i'),
            'Inscrições até' => $this->inscricoesAte?->format('d/m/Y H:i'),
            'Vagas' => $this->vagas === null ? 'sem limite' : (string) $this->vagas,
            'Taxa do associado' => $this->taxaAssociado->formatado(),
            'Taxa do convidado' => $this->taxaConvidado->formatado(),
            'Situação' => $this->situacao->rotulo(),
        ];
    }
}
