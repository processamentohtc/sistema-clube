<?php

declare(strict_types=1);

namespace Clube\Modules\Auditoria\Presentation;

use Clube\Kernel\Entrada\Entrada;
use Clube\Kernel\Entrada\EntradaInvalida;
use Clube\Kernel\Entrada\Leitor;
use Clube\Kernel\Events\EventDispatcher;
use Clube\Kernel\Http\NaoEncontrado;
use Clube\Kernel\Module\Catalogo;
use Clube\Kernel\Support\Planilha;
use Clube\Modules\Auditoria\Domain\AuditoriaExportada;
use Clube\Modules\Auditoria\Infrastructure\ConsultaAuditoria;
use Clube\Modules\Auditoria\Infrastructure\FiltroDaTrilha;
use Psr\Clock\ClockInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Twig\Environment;

/**
 * Consulta da auditoria (interna, somente leitura): a frase primeiro, para a diretoria; os
 * dados técnicos na tela do registro, para a TI (doc 15, §3 e §6).
 */
final class AuditoriaController
{
    private const int DIAS_AO_ABRIR = 30;

    public function __construct(
        private readonly Environment $twig,
        private readonly ConsultaAuditoria $consulta,
        private readonly Catalogo $catalogo,
        private readonly Planilha $planilha,
        private readonly EventDispatcher $events,
        private readonly ClockInterface $relogio,
    ) {
    }

    public function index(ServerRequestInterface $request): string
    {
        [$filtro, $pagina] = $this->ler($request);

        return $this->twig->render('@Auditoria/lista.html.twig', [
            'pagina' => $this->consulta->procurar($filtro, $pagina),
            'filtro' => $filtro,
            'modulos' => $this->modulos(),
            'conferencia' => $this->consulta->ultimaConferencia(),
        ]);
    }

    /**
     * @param array<string,string> $vars
     */
    public function ver(ServerRequestInterface $request, array $vars): string
    {
        $registro = $this->consulta->porId((int) $vars['id'])
            ?? throw new NaoEncontrado('Não encontramos este registro. Ele pode ter passado do prazo de guarda.');

        return $this->twig->render('@Auditoria/registro.html.twig', ['r' => $registro, 'modulos' => $this->modulos()]);
    }

    public function planilha(ServerRequestInterface $request): ResponseInterface
    {
        [$filtro] = $this->ler($request);
        $registros = $this->consulta->exportar($filtro);
        $this->events->dispatch(new AuditoriaExportada('planilha', count($registros), $filtro->emPalavras()));

        $modulos = $this->modulos();
        $fuso = new \DateTimeZone(date_default_timezone_get());

        return $this->planilha->baixar(
            'auditoria-' . $this->relogio->now()->setTimezone($fuso)->format('Y-m-d') . '.csv',
            ['Número', 'Data e hora', 'Quem', 'Ação', 'O que aconteceu', 'Registro', 'Antes e depois', 'Motivo', 'Sensível', 'Módulo', 'Aparelho', 'IP'],
            array_map(static fn (array $r): array => [
                (int) $r['numero'],
                $r['ocorrido_em']->setTimezone($fuso)->format('d/m/Y H:i:s'),
                (string) $r['usuario'],
                (string) $r['operacao'],
                (string) $r['descricao'],
                trim($r['registro_tipo'] . ' ' . $r['registro_nome']),
                implode(' | ', array_map(
                    static fn (array $m): string => sprintf('%s: de "%s" para "%s"', $m['campo'], $m['antes'] ?? 'vazio', $m['depois'] ?? 'vazio'),
                    $r['mudancas'],
                )),
                $r['justificativa'],
                $r['sensivel'] ? 'Sim' : 'Não',
                $modulos[$r['modulo']] ?? $r['modulo'],
                implode(', ', array_filter([$r['sistema_operacional'], $r['navegador']])),
                $r['ip'],
            ], $registros),
        );
    }

    /**
     * Página limpa, feita para imprimir ou salvar em PDF pelo próprio navegador.
     */
    public function relatorio(ServerRequestInterface $request): string
    {
        [$filtro] = $this->ler($request);
        $registros = $this->consulta->exportar($filtro);
        $this->events->dispatch(new AuditoriaExportada('relatório', count($registros), $filtro->emPalavras()));

        return $this->twig->render('@Auditoria/relatorio.html.twig', [
            'registros' => $registros,
            'filtro' => $filtro,
            'maximo' => ConsultaAuditoria::MAXIMO_EXPORTADO,
            'feito_em' => $this->relogio->now(),
        ]);
    }

    /**
     * Sem filtro de período, mostra os últimos dias; o histórico de um registro vem inteiro.
     *
     * @return array{FiltroDaTrilha, int}
     */
    private function ler(ServerRequestInterface $request): array
    {
        $modulos = array_keys($this->modulos());
        $padrao = $this->relogio->now()->setTimezone(new \DateTimeZone(date_default_timezone_get()))
            ->setTime(0, 0)->modify('-' . self::DIAS_AO_ABRIR . ' days');

        try {
            return Entrada::doEndereco($request)->ler(static function (Leitor $l) use ($modulos, $padrao): array {
                $tipo = $l->textoOpcional('tipo', 'Tipo', 60) ?? '';
                $registro = $l->textoOpcional('registro', 'Registro', 60) ?? '';
                $de = $l->diaOpcional('de', 'De');
                $ate = $l->diaOpcional('ate', 'Até');

                return [new FiltroDaTrilha(
                    $l->textoOpcional('busca', 'Busca', 100) ?? '',
                    $de ?? ($ate === null && $registro === '' ? $padrao : null),
                    $ate,
                    $l->opcaoOpcional('modulo', 'Módulo', $modulos) ?? '',
                    $l->marcado('sensivel'),
                    $tipo,
                    $registro,
                ), $l->inteiroOpcional('pagina', 'Página', 1, 100_000) ?? 1];
            });
        } catch (EntradaInvalida) {
            return [new FiltroDaTrilha(de: $padrao), 1];
        }
    }

    /**
     * @return array<string,string> nome => como a pessoa lê
     */
    private function modulos(): array
    {
        $modulos = [];
        foreach ($this->catalogo->instalados() as $modulo) {
            $modulos[$modulo->nome()] = $modulo->titulo();
        }
        asort($modulos);

        return $modulos;
    }
}
