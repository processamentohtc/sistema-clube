<?php

declare(strict_types=1);

namespace Clube\Modules\Pagamentos\Presentation;

use Clube\Kernel\Entrada\Entrada;
use Clube\Kernel\Entrada\EntradaInvalida;
use Clube\Kernel\Entrada\Leitor;
use Clube\Kernel\Http\NaoEncontrado;
use Clube\Modules\Inscricoes\Domain\InscricaoRepository;
use Clube\Modules\Pagamentos\Application\ProcessarAviso;
use Clube\Modules\Pagamentos\Domain\GatewayPagamento;
use Clube\Modules\Pagamentos\Domain\Pagamento;
use Clube\Modules\Pagamentos\Domain\PagamentoRepository;
use Clube\Modules\Pagamentos\Infrastructure\GatewaySimulado;
use Nyholm\Psr7\Factory\Psr17Factory;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Twig\Environment;

/**
 * Faz o papel da página do provedor em DESENVOLVIMENTO. As rotas só existem
 * quando o provedor ativo é o simulado.
 */
final class PagamentoSimuladoController
{
    public function __construct(
        private readonly GatewayPagamento $gateway,
        private readonly PagamentoRepository $pagamentos,
        private readonly InscricaoRepository $inscricoes,
        private readonly ProcessarAviso $processar,
        private readonly Environment $twig,
        private readonly Psr17Factory $psr17,
    ) {
    }

    /**
     * @param array<string,string> $vars
     */
    public function abrir(ServerRequestInterface $request, array $vars): string
    {
        $pagamento = $this->pagamentos->porReferencia($vars['referencia']);
        if ($pagamento === null) {
            throw new NaoEncontrado('Não encontramos este pagamento.');
        }

        return $this->twig->render('@Pagamentos/simulado.html.twig', [
            'pagamento' => $pagamento,
            'voltar' => $this->caminhoRetorno($pagamento),
        ]);
    }

    /**
     * @param array<string,string> $vars
     */
    public function concluir(ServerRequestInterface $request, array $vars): ResponseInterface
    {
        $pagamento = $this->pagamentos->porReferencia($vars['referencia']);
        if ($pagamento === null || !$this->gateway instanceof GatewaySimulado) {
            throw new NaoEncontrado('Não encontramos este pagamento.');
        }

        try {
            $resultado = Entrada::doFormulario($request)->ler(static fn (Leitor $l): string => $l->texto('resultado', 'Resultado', 20));
        } catch (EntradaInvalida) {
            throw new NaoEncontrado('Escolha um dos dois resultados na página do pagamento.');
        }
        $aviso = $this->gateway->montarAviso(
            $pagamento->referencia,
            $resultado === 'aprovado',
            $pagamento->valor->centavos(),
        );
        $this->processar->executar($aviso['corpo'], $aviso['cabecalhos']);

        return $this->psr17->createResponse(303)
            ->withHeader('Location', $this->caminhoRetorno($pagamento));
    }

    private function caminhoRetorno(Pagamento $pagamento): string
    {
        $codigo = $this->inscricoes->porId($pagamento->inscricaoId)?->codigo();

        return $codigo !== null ? '/inscricao/' . $codigo : '/portal/inscricoes/' . $pagamento->inscricaoId;
    }
}
