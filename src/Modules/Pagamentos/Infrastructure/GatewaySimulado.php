<?php

declare(strict_types=1);

namespace Clube\Modules\Pagamentos\Infrastructure;

use Clube\Modules\Eventos\Domain\Dinheiro;
use Clube\Modules\Pagamentos\Domain\AvisoInvalido;
use Clube\Modules\Pagamentos\Domain\AvisoPagamento;
use Clube\Modules\Pagamentos\Domain\Cobranca;
use Clube\Modules\Pagamentos\Domain\GatewayPagamento;
use Clube\Modules\Pagamentos\Domain\Pagamento;

/**
 * Provedor SIMULADO, para desenvolvimento e testes: nenhum dinheiro circula.
 * Percorre o mesmo caminho de um provedor real (página externa + aviso assinado
 * por HMAC-SHA256), para que a troca não mude as regras. Nunca roda em produção
 * — quem garante é a {@see GatewayFactory}.
 */
final class GatewaySimulado implements GatewayPagamento
{
    public const string PROVEDOR = 'simulado';
    public const string CABECALHO_ASSINATURA = 'x-assinatura';

    private readonly string $segredo;

    public function __construct(string $segredo = '')
    {
        // Sem segredo configurado, usa um aleatório que só vale neste processo:
        // a página simulada funciona e avisos vindos de fora são recusados.
        $this->segredo = $segredo !== '' ? $segredo : bin2hex(random_bytes(32));
    }

    public function provedor(): string
    {
        return self::PROVEDOR;
    }

    public function disponivel(): bool
    {
        return true;
    }

    public function abrirCobranca(Pagamento $pagamento, string $descricao, string $caminhoRetorno): Cobranca
    {
        return new Cobranca(
            idExterno: 'sim_' . substr(hash('sha256', $pagamento->referencia), 0, 16),
            urlPagamento: '/pagamento-simulado/' . $pagamento->referencia,
        );
    }

    public function lerAviso(string $corpo, array $cabecalhos): AvisoPagamento
    {
        $assinatura = $cabecalhos[self::CABECALHO_ASSINATURA] ?? '';
        if (!hash_equals($this->assinar($corpo), $assinatura)) {
            throw new AvisoInvalido('Assinatura do aviso não confere.');
        }

        $dados = json_decode($corpo, true);
        if (
            !is_array($dados)
            || !is_string($dados['referencia'] ?? null)
            || !in_array($dados['resultado'] ?? null, ['aprovado', 'recusado'], true)
            || !is_int($dados['valor'] ?? null)
            || $dados['valor'] < 0
        ) {
            throw new AvisoInvalido('Conteúdo do aviso ilegível.');
        }

        return new AvisoPagamento(
            referencia: $dados['referencia'],
            aprovado: $dados['resultado'] === 'aprovado',
            valor: new Dinheiro($dados['valor']),
        );
    }

    /**
     * Monta o aviso que um provedor real enviaria.
     *
     * @return array{corpo:string, cabecalhos:array<string,string>}
     */
    public function montarAviso(string $referencia, bool $aprovado, int $centavos): array
    {
        $corpo = json_encode([
            'referencia' => $referencia,
            'resultado' => $aprovado ? 'aprovado' : 'recusado',
            'valor' => $centavos,
        ], JSON_THROW_ON_ERROR);

        return [
            'corpo' => $corpo,
            'cabecalhos' => [self::CABECALHO_ASSINATURA => $this->assinar($corpo)],
        ];
    }

    private function assinar(string $corpo): string
    {
        return hash_hmac('sha256', $corpo, $this->segredo);
    }
}
