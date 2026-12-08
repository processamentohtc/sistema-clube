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

    /**
     * Um envio VÁLIDO por rota de escrita: conta que age e campos. Ao criar uma
     * rota, acrescente o exemplo dela; cada campo será atacado sozinho.
     */
    private const array EXEMPLOS = [
        'POST /entrar' => [null, ['meio' => 'senha', 'email' => 'ninguem@clube.test', 'senha' => 'errada']],
        'POST /entrar/continuar' => [null, ['meio' => 'senha', 'senha' => 'errada']],
        'POST /conta/senha' => ['carlos@clube.test', [
            'senha' => 'portal123',
            'senha_nova' => 'saque e voleio',
            'senha_repetida' => 'saque e voleio',
        ]],
        'POST /associados' => ['admin@clube.test', self::ASSOCIADO + ['consentimento' => '1']],
        'POST /associados/{id:\d+}' => ['admin@clube.test', ['cpf' => '529.982.247-25', 'situacao' => 'ativo'] + self::ASSOCIADO],
        'POST /associados/{id:\d+}/excluir' => ['admin@clube.test', []],
        'POST /gestao/eventos' => ['admin@clube.test', self::EVENTO],
        'POST /gestao/eventos/{id:\d+}' => ['admin@clube.test', self::EVENTO],
        'POST /gestao/eventos/{id:\d+}/excluir' => ['admin@clube.test', []],
        'POST /gestao/eventos/{id:\d+}/convite' => ['admin@clube.test', []],
        'POST /portal/eventos/{id:\d+}/inscrever' => ['carlos@clube.test', []],
        'POST /portal/inscricoes/{id:\d+}/cancelar' => ['carlos@clube.test', []],
        'POST /portal/inscricoes/{id:\d+}/pagar' => ['carlos@clube.test', []],
        'POST /convite/{token:[A-Za-z0-9_]+}' => [null, [
            'nome' => "Joana D'Ávila",
            'email' => 'joana@exemplo.com',
            'telefone' => '(11) 98888-0000',
            'consentimento' => '1',
        ]],
        'POST /inscricao/{codigo:ins_[a-f0-9]+}/pagar' => [null, []],
        'POST /pagamentos/aviso' => [null, []],
        'POST /pagamento-simulado/{referencia:pag_[a-f0-9]+}' => [null, ['resultado' => 'aprovado']],
    ];

    private const array ASSOCIADO = [
        'nome' => 'Ana Souza',
        'cpf' => '168.995.350-09',
        'email' => 'ana@exemplo.com',
        'telefone' => '11988880000',
        'categoria_id' => '1',
        'dep_nome' => ['Pedro Souza', ''],
        'dep_parentesco' => ['Filho', ''],
    ];

    private const array EVENTO = [
        'titulo' => 'Aulão de saque',
        'descricao' => "Primeira linha\nSegunda linha",
        'local' => 'Quadra 2',
        'inicio_em' => '2099-03-10T09:00',
        'inscricoes_ate' => '2099-03-01T18:00',
        'vagas' => '20',
        'taxa_associado' => '1.250,50',
        'taxa_convidado' => '80',
        'situacao' => 'publicado',
    ];

    public function testTodaRotaDeEscritaTemExemplo(): void
    {
        $rotas = [];
        foreach ($this->subir(self::modulos())->get(RouteCollector::class)->all() as $rota) {
            if ($rota['method'] !== 'GET') {
                $rotas[] = $rota['method'] . ' ' . $rota['path'];
            }
        }
        $exemplos = array_keys(self::EXEMPLOS);
        sort($rotas);
        sort($exemplos);

        self::assertSame($rotas, $exemplos, 'Acrescente em EXEMPLOS um envio válido para a rota nova.');
    }

    #[DataProvider('cadaRota')]
    public function testAtaqueACadaCampo(string $rota): void
    {
        [$conta, $campos] = self::EXEMPLOS[$rota];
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
            self::assertStringNotContainsString(self::ROTEIRO, $visita['corpo'], "{$visita['rota']} devolveu código ativo");
        }
    }

    #[DataProvider('cadaFormulario')]
    public function testOExemploValidoEAceito(string $rota): void
    {
        [$conta, $campos] = self::EXEMPLOS[$rota];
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
     * @return iterable<string, array{string}>
     */
    public static function cadaRota(): iterable
    {
        foreach (array_keys(self::EXEMPLOS) as $rota) {
            yield $rota => [$rota];
        }
    }

    /**
     * Rotas com campos que respondem redirecionando. As de acesso têm testes próprios (AcessoTest).
     *
     * @return iterable<string, array{string}>
     */
    public static function cadaFormulario(): iterable
    {
        foreach (self::EXEMPLOS as $rota => [, $campos]) {
            if ($campos !== [] && !str_starts_with($rota, 'POST /entrar') && $rota !== 'POST /conta/senha') {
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
