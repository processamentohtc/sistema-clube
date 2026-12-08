<?php

declare(strict_types=1);

namespace Clube\Modules\Pagamentos\Application;

use Clube\Kernel\Events\EventDispatcher;
use Clube\Modules\Eventos\Domain\EventoRepository;
use Clube\Modules\Inscricoes\Domain\Inscricao;
use Clube\Modules\Inscricoes\Domain\InscricaoRepository;
use Clube\Modules\Inscricoes\Domain\SituacaoInscricao;
use Clube\Modules\Pagamentos\Domain\FalhaNoGateway;
use Clube\Modules\Pagamentos\Domain\GatewayPagamento;
use Clube\Modules\Pagamentos\Domain\Pagamento;
use Clube\Modules\Pagamentos\Domain\PagamentoIniciado;
use Clube\Modules\Pagamentos\Domain\PagamentoRepository;
use Psr\Log\LoggerInterface;

/**
 * Caso de uso: levar a pessoa à página de pagamento da taxa da inscrição dela.
 *
 * A posse é verificada aqui: o associado pelo vínculo da sessão; o convidado
 * pelo código da própria inscrição. Reaproveita a cobrança em aberto — clicar
 * duas vezes em "Pagar" não gera duas cobranças.
 */
final class IniciarPagamento
{
    public function __construct(
        private readonly PagamentoRepository $pagamentos,
        private readonly InscricaoRepository $inscricoes,
        private readonly EventoRepository $eventos,
        private readonly GatewayPagamento $gateway,
        private readonly EventDispatcher $events,
        private readonly LoggerInterface $logger,
    ) {
    }

    /**
     * @return string endereço da página de pagamento
     */
    public function doAssociado(int $inscricaoId, int $associadoId): string
    {
        $inscricao = $this->inscricoes->porId($inscricaoId);
        if ($inscricao === null || !$inscricao->pertenceA($associadoId)) {
            throw new \DomainException('Inscrição não encontrada.');
        }

        return $this->iniciar($inscricao, '/portal/inscricoes/' . $inscricaoId);
    }

    /**
     * @return string endereço da página de pagamento
     */
    public function doConvidado(string $codigo): string
    {
        $inscricao = $this->inscricoes->porCodigo($codigo);
        if ($inscricao === null) {
            throw new \DomainException('Inscrição não encontrada.');
        }

        return $this->iniciar($inscricao, '/inscricao/' . $codigo);
    }

    private function iniciar(Inscricao $inscricao, string $caminhoRetorno): string
    {
        $inscricaoId = $inscricao->id();
        if ($inscricaoId === null || $inscricao->situacao() !== SituacaoInscricao::Pendente) {
            throw new \DomainException('Esta inscrição não tem pagamento pendente.');
        }

        $evento = $this->eventos->porId($inscricao->eventoId());
        if ($evento === null || !$evento->situacao()->ehPublico()) {
            throw new \DomainException('Este evento não está mais recebendo pagamentos. Procure a secretaria.');
        }

        if (!$this->gateway->disponivel()) {
            throw new \DomainException('O pagamento online não está disponível no momento. Procure a secretaria.');
        }

        $pagamento = $this->pagamentos->emAbertoDaInscricao($inscricaoId);

        // Cobrança aberta em um provedor que não é mais o atual: não serve mais.
        if ($pagamento !== null && $pagamento->provedor !== $this->gateway->provedor()) {
            $this->pagamentos->cancelarEmAberto($inscricaoId);
            $pagamento = null;
        }

        if ($pagamento?->urlPagamento !== null) {
            return $pagamento->urlPagamento;
        }

        $pagamento ??= $this->pagamentos->abrir(
            Pagamento::novo($inscricaoId, $inscricao->valor(), $this->gateway->provedor())
        );

        try {
            $cobranca = $this->gateway->abrirCobranca($pagamento, $evento->titulo(), $caminhoRetorno);
        } catch (FalhaNoGateway $e) {
            // Segue em aberto e sem página: a próxima tentativa repete a chamada
            // com a MESMA referência (idempotente no provedor).
            $this->logger->error('Falha ao abrir cobrança no provedor.', [
                'referencia' => $pagamento->referencia,
                'exception' => $e,
            ]);
            throw new \DomainException(
                'Não foi possível abrir o pagamento agora. Sua inscrição está guardada; tente novamente em instantes.'
            );
        }

        $this->pagamentos->registrarCobranca($pagamento->referencia, $cobranca);
        $this->events->dispatch(new PagamentoIniciado(
            $pagamento->referencia,
            $evento->titulo(),
            $pagamento->valor->formatado(),
        ));

        return $cobranca->urlPagamento;
    }
}
