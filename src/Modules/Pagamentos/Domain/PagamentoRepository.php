<?php

declare(strict_types=1);

namespace Clube\Modules\Pagamentos\Domain;

/**
 * Contrato de persistência de Pagamento. As mudanças de situação são atômicas e
 * devolvem se ALGO mudou — é o que torna seguro receber o mesmo aviso duas vezes.
 */
interface PagamentoRepository
{
    /**
     * Grava a cobrança e devolve a que está em aberto para a inscrição. Se outra
     * requisição já abriu uma, devolve a existente (nunca duas em aberto).
     */
    public function abrir(Pagamento $pagamento): Pagamento;

    public function emAbertoDaInscricao(int $inscricaoId): ?Pagamento;

    /**
     * A tentativa de pagamento mais recente da inscrição.
     */
    public function ultimoDaInscricao(int $inscricaoId): ?Pagamento;

    public function porReferencia(string $referencia): ?Pagamento;

    /**
     * Pagamentos das inscrições de um evento, do mais antigo ao mais recente.
     *
     * @return list<Pagamento>
     */
    public function doEvento(int $eventoId): array;

    public function registrarCobranca(string $referencia, Cobranca $cobranca): void;

    /**
     * Marca como pago, a menos que já esteja. Aceita vir de "não aprovado" ou
     * "cancelado": se o dinheiro entrou, o fato precisa ficar registrado.
     */
    public function marcarPago(string $referencia): bool;

    /**
     * Marca como não aprovado somente se ainda estava aguardando.
     */
    public function marcarRecusado(string $referencia): bool;

    /**
     * Cancela a cobrança em aberto da inscrição, se houver.
     */
    public function cancelarEmAberto(int $inscricaoId): bool;
}
