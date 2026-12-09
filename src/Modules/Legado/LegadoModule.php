<?php

declare(strict_types=1);

namespace Clube\Modules\Legado;

use Clube\Kernel\Ambiente\ConferenciaDoAmbiente;
use Clube\Kernel\Ambiente\Verificacao;
use Clube\Kernel\Config\Config;
use Clube\Kernel\Events\EventDispatcher;
use Clube\Kernel\Http\RouteCollector;
use Clube\Kernel\Integracao\Vinculos;
use Clube\Kernel\Module\Modulo;
use Clube\Modules\Associados\Domain\AssociadoExcluido;
use Clube\Modules\Legado\Infrastructure\FabricaDaFonte;
use Clube\Modules\Legado\Infrastructure\TradutorDoLegado;
use Clube\Modules\Legado\Presentation\SimularLegadoCommand;
use Clube\Modules\Mensalidades\Domain\FonteDeMensalidades;
use Psr\Container\ContainerInterface;

/**
 * A fronteira com o sistema em Delphi 7 e Firebird (ADR 0009). Só ele conhece o formato de lá;
 * ninguém usa as classes dele. Responde a portas de outros módulos, hoje a das mensalidades.
 *
 * A conexão real ainda não existe, por decisão do clube. Como fazê-la: framework-docs/ligar-o-legado.md
 */
final class LegadoModule extends Modulo
{
    public function register(
        RouteCollector $routes,
        EventDispatcher $events,
        ContainerInterface $container,
    ): void {
        $container->get(ConferenciaDoAmbiente::class)->registrar(
            static fn (): array => $container->get(Config::class)->get('legado.fonte') === FabricaDaFonte::SIMULADA
                ? [Verificacao::erro('LEGADO_FONTE está "simulada": as mensalidades seriam fictícias. Use "nenhuma".')]
                : []
        );
        $events->listen(AssociadoExcluido::class, static function (AssociadoExcluido $e) use ($container): void {
            $container->get(Vinculos::class)->desligar(TradutorDoLegado::SISTEMA, TradutorDoLegado::ASSOCIADO, $e->associadoId);
        });
    }

    public function titulo(): string
    {
        return 'Sistema legado';
    }

    public function ligacoes(): array
    {
        return [
            FonteDeMensalidades::class => static fn (FabricaDaFonte $fabrica): FonteDeMensalidades => $fabrica->criar(),
        ];
    }

    public function comandos(): array
    {
        return [SimularLegadoCommand::class];
    }
}
