<?php

declare(strict_types=1);

namespace Clube\Modules\Pagamentos\Presentation;

use Clube\Kernel\Entrada\Entrada;
use Clube\Kernel\Http\NaoEncontrado;
use Clube\Modules\Eventos\Domain\EventoRepository;
use Clube\Modules\Pagamentos\Domain\SituacaoPagamento;
use Clube\Shared\Pagina;
use Psr\Http\Message\ServerRequestInterface;
use Twig\Environment;

/**
 * Pagamentos online de um evento, para a equipe (permissão 'pagamentos.ver'). Só leitura.
 */
final class PagamentoGestaoController
{
    private const string A_DEVOLVER = 'a_devolver';

    public function __construct(
        private readonly PagamentosDoEvento $pagamentos,
        private readonly EventoRepository $eventos,
        private readonly Environment $twig,
    ) {
    }

    /**
     * @param array<string,string> $vars
     */
    public function doEvento(ServerRequestInterface $request, array $vars): string
    {
        $evento = $this->eventos->porId((int) $vars['id'])
            ?? throw new NaoEncontrado('Não encontramos este evento. Ele pode ter sido excluído.');
        [, $pagina] = Entrada::daLista($request);
        $mostrar = Entrada::filtroDaLista($request, 'mostrar', [self::A_DEVOLVER, ...array_column(SituacaoPagamento::cases(), 'value')]);

        $linhas = $this->pagamentos->linhas($evento);
        $escolher = static fn (string $opcao): array => array_values(array_filter(
            $linhas,
            static fn (array $l): bool => $opcao === '' || ($opcao === self::A_DEVOLVER ? $l['a_devolver'] : $l['pagamento']->situacao->value === $opcao),
        ));

        $filtros = [];
        $rotulos = ['' => 'Todos', self::A_DEVOLVER => 'Avaliar devolução'];
        foreach (SituacaoPagamento::cases() as $situacao) {
            $rotulos[$situacao->value] = $situacao->rotulo();
        }
        foreach ($rotulos as $valor => $rotulo) {
            $quantos = count($escolher($valor));
            if ($valor === '' || $quantos > 0 || $valor === $mostrar) {
                $filtros[] = ['valor' => $valor, 'rotulo' => $rotulo, 'quantos' => $quantos];
            }
        }

        return $this->twig->render('@Pagamentos/gestao_lista.html.twig', [
            'evento' => $evento,
            'pagina' => Pagina::de($escolher($mostrar), $pagina),
            'filtros' => $filtros,
            'mostrar' => $mostrar,
            'resumo' => $this->pagamentos->resumo($evento),
        ]);
    }
}
