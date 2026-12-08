<?php

declare(strict_types=1);

namespace Clube\Modules\Pagamentos\Domain;

use Clube\Shared\Dinheiro;

/**
 * Agregado Pagamento: uma tentativa de pagar a taxa de uma inscrição. Guarda só
 * identificações e o valor — dados de cartão/conta ficam no provedor, nunca aqui.
 */
final readonly class Pagamento
{
    public function __construct(
        public ?int $id,
        public int $inscricaoId,
        public string $referencia,
        public Dinheiro $valor,
        public string $provedor,
        public SituacaoPagamento $situacao = SituacaoPagamento::Aguardando,
        public ?string $idExterno = null,
        public ?string $urlPagamento = null,
        public ?\DateTimeImmutable $criadoEm = null,
        public ?\DateTimeImmutable $pagoEm = null,
    ) {
    }

    /**
     * Nova cobrança, com referência de alta entropia (não adivinhável).
     */
    public static function novo(int $inscricaoId, Dinheiro $valor, string $provedor): self
    {
        return new self(
            id: null,
            inscricaoId: $inscricaoId,
            referencia: 'pag_' . bin2hex(random_bytes(16)),
            valor: $valor,
            provedor: $provedor,
        );
    }
}
