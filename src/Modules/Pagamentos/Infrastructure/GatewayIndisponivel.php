<?php

declare(strict_types=1);

namespace Clube\Modules\Pagamentos\Infrastructure;

use Clube\Modules\Pagamentos\Domain\AvisoInvalido;
use Clube\Modules\Pagamentos\Domain\AvisoPagamento;
use Clube\Modules\Pagamentos\Domain\Cobranca;
use Clube\Modules\Pagamentos\Domain\FalhaNoGateway;
use Clube\Modules\Pagamentos\Domain\GatewayPagamento;
use Clube\Modules\Pagamentos\Domain\Pagamento;

/**
 * Nenhum provedor configurado: não abre cobrança e não aceita aviso algum.
 */
final class GatewayIndisponivel implements GatewayPagamento
{
    public function provedor(): string
    {
        return 'nenhum';
    }

    public function disponivel(): bool
    {
        return false;
    }

    public function abrirCobranca(Pagamento $pagamento, string $descricao, string $caminhoRetorno): Cobranca
    {
        throw new FalhaNoGateway('Nenhum provedor de pagamento configurado.');
    }

    public function lerAviso(string $corpo, array $cabecalhos): AvisoPagamento
    {
        throw new AvisoInvalido('Nenhum provedor de pagamento configurado.');
    }
}
