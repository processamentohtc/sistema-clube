<?php

declare(strict_types=1);

namespace Clube\Tests\Arquitetura;

use Clube\Kernel\Http\HttpKernel;
use Clube\Kernel\Support\Navegacao;
use Clube\Modules\Eventos\EventosModule;
use Nyholm\Psr7\ServerRequest;
use Psr\Container\ContainerInterface;

/**
 * O menu de cada pessoa: só aonde ela pode ir, e só o que está ligado.
 */
final class MenuTest extends SistemaCompletoTestCase
{
    public function testTodoDestinoDoMenuAbreParaQuemOVe(): void
    {
        $container = $this->subir(self::modulos());
        foreach (['admin@clube.test' => Navegacao::EQUIPE, 'carlos@clube.test' => Navegacao::PORTAL] as $conta => $menu) {
            $this->agirComo($container, $conta);
            $this->abrir($container, '/conta');
            $itens = $container->get(Navegacao::class)->itens($menu);

            if ($menu === Navegacao::PORTAL) {
                self::assertCount(4, $itens, 'Na barra inferior do portal cabem 4 destinos (ADR 0014).');
            }
            foreach ($itens as $item) {
                self::assertSame(200, $this->abrir($container, $item['endereco']), "{$conta}: {$item['endereco']}");
            }
        }
    }

    public function testQuemNaoTemPermissaoNaoVeODestino(): void
    {
        $container = $this->subir(self::modulos());
        $this->agirComo($container, 'carlos@clube.test');
        $this->abrir($container, '/conta');

        self::assertSame(['/conta'], $this->enderecos($container, Navegacao::EQUIPE));
    }

    public function testDesligarUmModuloTiraOsDestinosDele(): void
    {
        $container = $this->subir(array_values(array_diff(self::modulos(), [EventosModule::class])));
        $this->agirComo($container, 'admin@clube.test');
        $this->abrir($container, '/conta');

        $enderecos = $this->enderecos($container, Navegacao::EQUIPE);
        self::assertContains('/associados', $enderecos);
        self::assertNotContains('/gestao/eventos', $enderecos);
    }

    public function testMarcaSoODestinoMaisEspecificoDaTelaAberta(): void
    {
        $container = $this->subir(self::modulos());
        $this->agirComo($container, 'carlos@clube.test');

        foreach (['/portal' => '/portal', '/portal/eventos' => '/portal/eventos', '/conta' => '/conta'] as $aberta => $marcado) {
            $this->abrir($container, $aberta);
            $atuais = array_filter(
                $container->get(Navegacao::class)->itens(Navegacao::PORTAL),
                static fn (array $item): bool => $item['atual'],
            );

            self::assertSame([$marcado], array_column($atuais, 'endereco'));
        }
    }

    private function abrir(ContainerInterface $container, string $caminho): int
    {
        return $container->get(HttpKernel::class)->handle(new ServerRequest('GET', $caminho))->getStatusCode();
    }

    /**
     * @param Navegacao::EQUIPE|Navegacao::PORTAL $menu
     * @return list<string>
     */
    private function enderecos(ContainerInterface $container, string $menu): array
    {
        return array_column($container->get(Navegacao::class)->itens($menu), 'endereco');
    }
}
