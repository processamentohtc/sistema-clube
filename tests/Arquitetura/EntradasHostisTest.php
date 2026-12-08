<?php

declare(strict_types=1);

namespace Clube\Tests\Arquitetura;

use Clube\Kernel\Audit\AuditSubscriber;
use Clube\Kernel\Events\EventDispatcher;
use Clube\Kernel\Http\HttpKernel;
use Clube\Kernel\Http\RouteCollector;
use Nyholm\Psr7\ServerRequest;
use PHPUnit\Framework\Attributes\DataProvider;
use Psr\Container\ContainerInterface;

/**
 * Envia conteúdo malicioso a cada campo de cada rota de escrita (ADR 0006). Nada
 * pode derrubar o sistema, revelar avisos internos ou voltar ativo para uma tela.
 */
final class EntradasHostisTest extends SistemaCompletoTestCase
{
    private const string ROTEIRO = '<script>alert(1)</script>';

    public function testTodaRotaDeEscritaTemExemplo(): void
    {
        $rotas = [];
        foreach ($this->subir(self::modulos())->get(RouteCollector::class)->all() as $rota) {
            if ($rota['method'] !== 'GET') {
                $rotas[] = $rota['method'] . ' ' . $rota['path'];
            }
        }
        $exemplos = array_keys(self::exemplos());
        sort($rotas);
        sort($exemplos);

        self::assertSame($rotas, $exemplos, 'Acrescente um envio válido para a rota nova em tests/Modules/<Módulo>/exemplos.php.');
    }

    #[DataProvider('cadaRota')]
    public function testAtaqueACadaCampo(string $rota): void
    {
        [$conta, $campos] = self::exemplos()[$rota];
        $container = $this->subir(self::modulos());
        $container->get(AuditSubscriber::class)->subscribe($container->get(EventDispatcher::class));

        foreach ($campos as $campo => $valido) {
            foreach (self::ataques() as $nome => $ataque) {
                $this->enviarSemDano($container, $rota, $conta, [$campo => $ataque] + $campos, "{$campo}: {$nome}");
                if (is_array($valido)) {
                    $this->enviarSemDano($container, $rota, $conta, [$campo => [$ataque]] + $campos, "{$campo}[]: {$nome}");
                }
            }
        }
        $this->enviarSemDano($container, $rota, $conta, [], 'sem nenhum campo');
        $this->enviarSemDano($container, $rota, $conta, ['inesperado' => self::ROTEIRO] + $campos, 'campo a mais');

        // O que tiver sido gravado também não pode voltar ativo em nenhuma tela.
        foreach ($this->visitar($container) as $visita) {
            self::assertLessThan(500, $visita['status'], "{$visita['rota']} quebrou depois dos ataques a {$rota}");
            // Um arquivo baixado não é aberto pelo navegador: ali o texto é só texto.
            if (!$visita['baixa']) {
                self::assertStringNotContainsString(self::ROTEIRO, $visita['corpo'], "{$visita['rota']} devolveu código ativo");
            }
        }
    }

    #[DataProvider('cadaFormulario')]
    public function testOExemploValidoEAceito(string $rota): void
    {
        [$conta, $campos] = self::exemplos()[$rota];
        $resposta = $this->enviar($this->subir(self::modulos()), $rota, $conta, $campos);

        // Redireciona só quem foi aceito; recusado recebe o formulário de volta.
        self::assertContains($resposta['status'], [302, 303], mb_substr(strip_tags($resposta['corpo']), 0, 800));
    }

    public function testEnderecoECabecalhosHostis(): void
    {
        $container = $this->subir(self::modulos());
        $container->get(AuditSubscriber::class)->subscribe($container->get(EventDispatcher::class));
        $this->agirComo($container, 'admin@clube.test');
        $kernel = $container->get(HttpKernel::class);

        foreach (['/hello/%FF%FE', '/hello/%00', '/hello/' . rawurlencode(self::ROTEIRO), '/associados/99999999999999999999999'] as $caminho) {
            $resposta = $kernel->handle(new ServerRequest('GET', $caminho));
            self::assertLessThan(500, $resposta->getStatusCode(), $caminho);
            self::assertStringNotContainsString(self::ROTEIRO, (string) $resposta->getBody());
        }

        foreach (self::ataques() as $nome => $ataque) {
            $request = (new ServerRequest('GET', '/auditoria', ['User-Agent' => is_string($ataque) ? str_replace(["\0", "\r", "\n"], '', $ataque) : 'x']))
                ->withQueryParams(['usuario' => $ataque, 'modulo' => $ataque, 'tipo' => $ataque]);
            $resposta = $kernel->handle($request);
            self::assertSame(200, $resposta->getStatusCode(), $nome);
            self::assertStringNotContainsString(self::ROTEIRO, (string) $resposta->getBody(), $nome);
        }
    }

    public function testRequisicaoGrandeDemaisERecusada(): void
    {
        $container = $this->subir(self::modulos());
        $grande = new ServerRequest('POST', '/entrar', ['Sec-Fetch-Site' => 'same-origin'], str_repeat('x', 1_048_577));

        self::assertSame(413, $container->get(HttpKernel::class)->handle($grande)->getStatusCode());
    }

    /**
     * Os exemplos de cada módulo.
     *
     * @return array<string, array{0:?string, 1:array<string,mixed>, 2?:bool}> rota => [conta que age, campos válidos,
     *         false se o envio aceito não redireciona]
     */
    private static function exemplos(): array
    {
        $exemplos = [];
        foreach (glob(CodigoFonte::raiz() . '/tests/Modules/*/exemplos.php') ?: [] as $arquivo) {
            $exemplos += require $arquivo;
        }

        return $exemplos;
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function cadaRota(): iterable
    {
        foreach (array_keys(self::exemplos()) as $rota) {
            yield $rota => [$rota];
        }
    }

    /**
     * Rotas com campos que respondem redirecionando.
     *
     * @return iterable<string, array{string}>
     */
    public static function cadaFormulario(): iterable
    {
        foreach (self::exemplos() as $rota => $exemplo) {
            $campos = $exemplo[1];
            if ($campos !== [] && ($exemplo[2] ?? true)) {
                yield $rota => [$rota];
            }
        }
    }

    /**
     * @return array<string,mixed>
     */
    private static function ataques(): array
    {
        return [
            'lista no lugar de texto' => ['a', 'b'],
            'lista dentro de lista' => [['a' => ['b' => 'c']]],
            'bytes que não são texto' => "\xff\xfe\xc3\x28",
            'byte nulo' => "Ana\0Souza",
            'quebras de linha' => "Ana\r\nSet-Cookie: x=1",
            'código em página' => self::ROTEIRO,
            'fechamento de atributo' => '"\'>' . self::ROTEIRO,
            'SQL' => "'; DROP TABLE associados; --",
            'modelo Twig' => '{{ 7*7 }}{% include "layout.html.twig" %}',
            'caminho de arquivo' => '../../../../etc/passwd',
            'texto invertido' => "\u{202E}oãoJ",
            'texto enorme' => str_repeat('Á', 20000),
            'número gigante' => '99999999999999999999999999',
            'número negativo' => '-1',
            'notação científica' => '1e309',
            'data que não existe' => '2099-02-31T10:00',
            'data por extenso' => 'tomorrow',
            'só espaços' => "  \u{00A0}\u{200B}  ",
        ];
    }

    /**
     * @param array<string,mixed> $campos
     */
    private function enviarSemDano(ContainerInterface $container, string $rota, ?string $conta, array $campos, string $caso): void
    {
        $resposta = $this->enviar($container, $rota, $conta, $campos);

        self::assertLessThan(500, $resposta['status'], "{$rota} falhou com {$caso}");
        self::assertStringNotContainsString(self::ROTEIRO, $resposta['corpo'], "{$rota} devolveu código ativo com {$caso}");
    }

    /**
     * @param array<string,mixed> $campos
     * @return array{status:int, corpo:string}
     */
    private function enviar(ContainerInterface $container, string $rota, ?string $conta, array $campos): array
    {
        $this->agirComo($container, $conta);
        [$metodo, $caminho] = explode(' ', $rota, 2);
        $resposta = $container->get(HttpKernel::class)->handle(
            (new ServerRequest($metodo, $this->preencher($caminho), ['Sec-Fetch-Site' => 'same-origin']))->withParsedBody($campos)
        );

        return ['status' => $resposta->getStatusCode(), 'corpo' => (string) $resposta->getBody()];
    }
}
