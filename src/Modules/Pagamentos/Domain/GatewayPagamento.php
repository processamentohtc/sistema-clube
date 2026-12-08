<?php

declare(strict_types=1);

namespace Clube\Modules\Pagamentos\Domain;

/**
 * Porta para o provedor de pagamento. O domínio só conhece este contrato;
 * trocar de provedor é escrever outra implementação (ADR 0004).
 */
interface GatewayPagamento
{
    /**
     * Nome curto gravado em cada pagamento (ex.: "simulado").
     */
    public function provedor(): string;

    public function disponivel(): bool;

    /**
     * Abre a cobrança no provedor. Deve ser IDEMPOTENTE pela referência do
     * pagamento: repetir a chamada não pode gerar uma segunda cobrança.
     *
     * @throws FalhaNoGateway
     */
    public function abrirCobranca(Pagamento $pagamento, string $descricao, string $caminhoRetorno): Cobranca;

    /**
     * Confere a AUTENTICIDADE do aviso recebido e o traduz.
     *
     * @param array<string,string> $cabecalhos nomes em minúsculas
     * @throws AvisoInvalido
     */
    public function lerAviso(string $corpo, array $cabecalhos): AvisoPagamento;
}
