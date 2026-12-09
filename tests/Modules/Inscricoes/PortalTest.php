<?php

declare(strict_types=1);

namespace Clube\Tests\Modules\Inscricoes;

use Clube\Kernel\Database\Connection;
use Clube\Kernel\Http\HttpKernel;
use Clube\Modules\Inscricoes\Domain\InscricaoRepository;
use Clube\Modules\Inscricoes\Domain\SituacaoInscricao;
use Clube\Modules\Inscricoes\InscricoesModule;
use Clube\Modules\Mensalidades\MensalidadesModule;
use Clube\Modules\Reservas\ReservasModule;
use Clube\Tests\Arquitetura\SistemaCompletoTestCase;
use Nyholm\Psr7\ServerRequest;
use Psr\Container\ContainerInterface;

/**
 * O caminho do associado no portal: evento -> inscrição -> pagamento -> cancelamento.
 */
final class PortalTest extends SistemaCompletoTestCase
{
    private const string ASSOCIADO = 'carlos@clube.test';

    public function testInscreverLevaAInscricaoComOProximoPasso(): void
    {
        $c = $this->entrar();

        self::assertStringContainsString('Inscrever-se', $this->pedir($c, 'GET', '/portal/eventos/1')[1]);

        [$status, , $inscricao] = $this->pedir($c, 'POST', '/portal/eventos/1/inscrever');
        self::assertSame(303, $status);
        self::assertMatchesRegularExpression('#^/portal/inscricoes/\d+$#', $inscricao);
        self::assertStringContainsString('Pagar R$ 50,00', $this->pedir($c, 'GET', $inscricao)[1]);

        // O início passa a mostrar o que falta fazer, e o evento leva à inscrição existente.
        self::assertStringContainsString('href="' . $inscricao . '"', $this->pedir($c, 'GET', '/portal')[1]);
        self::assertStringContainsString('Ver minha inscrição', $this->pedir($c, 'GET', '/portal/eventos/1')[1]);

        // Tocar duas vezes não inscreve duas vezes.
        [$status, $corpo] = $this->pedir($c, 'POST', '/portal/eventos/1/inscrever');
        self::assertSame(200, $status);
        self::assertStringContainsString('Você já está inscrito', $corpo);
    }

    public function testPagamentoVoltaParaAPropriaInscricao(): void
    {
        $c = $this->entrar();
        $inscricao = $this->pedir($c, 'POST', '/portal/eventos/1/inscrever')[2];
        $provedor = $this->pedir($c, 'POST', $inscricao . '/pagar')[2];

        self::assertSame($inscricao, $this->pedir($c, 'POST', $provedor, ['resultado' => 'aprovado'])[2]);
        $corpo = $this->pedir($c, 'GET', $inscricao)[1];
        self::assertStringContainsString('Tudo certo', $corpo);
        self::assertStringContainsString('Sobre a devolução da taxa, fale com a secretaria', $corpo);
    }

    public function testInscricaoDeOutraPessoaNaoExisteParaEla(): void
    {
        $c = $this->entrar(); // a inscrição 1 é de um convidado

        self::assertSame(404, $this->pedir($c, 'GET', '/portal/inscricoes/1')[0]);
        self::assertSame(404, $this->pedir($c, 'POST', '/portal/inscricoes/1/cancelar')[0]);
        self::assertSame(SituacaoInscricao::Pendente, $c->get(InscricaoRepository::class)->porId(1)?->situacao());
    }

    public function testEventoPassadoSaiDaAgendaENaoSeCancelaMais(): void
    {
        $c = $this->entrar();
        $inscricao = $this->pedir($c, 'POST', '/portal/eventos/1/inscrever')[2];
        $c->get(Connection::class)->db()->executeStatement(
            'UPDATE eventos SET inicio_em = ?, inscricoes_ate = NULL WHERE id = 1',
            [(new \DateTimeImmutable('-2 days'))->format('Y-m-d H:i:s')],
        );

        self::assertStringNotContainsString('Torneio de Verão', $this->pedir($c, 'GET', '/eventos')[1]);
        self::assertStringNotContainsString('Torneio de Verão', $this->pedir($c, 'GET', '/portal/eventos')[1]);
        self::assertStringContainsString('Anteriores e canceladas', $this->pedir($c, 'GET', '/portal/inscricoes')[1]);
        self::assertStringNotContainsString('Cancelar inscrição', $this->pedir($c, 'GET', $inscricao)[1]);
        // O botão some, e o servidor também recusa.
        self::assertStringContainsString('já aconteceu', $this->pedir($c, 'POST', $inscricao . '/cancelar')[1]);
    }

    public function testDepoisDeEntrarAbreATelaPedidaENuncaOutroSite(): void
    {
        $c = $this->entrar();

        $abrir = static fn (string $para): string => $c->get(HttpKernel::class)
            ->handle((new ServerRequest('GET', '/entrar'))->withQueryParams(['para' => $para]))
            ->getHeaderLine('Location');

        self::assertSame('/portal/eventos/1', $abrir('/portal/eventos/1'));
        self::assertSame('/portal', $abrir('//mal.test'));
        self::assertSame('/portal', $abrir('https://mal.test'));
    }

    public function testInicioFuncionaSemOsModulosQueODestacam(): void
    {
        $c = $this->subir(array_values(array_diff(self::modulos(), [InscricoesModule::class, MensalidadesModule::class, ReservasModule::class])));
        $this->agirComo($c, self::ASSOCIADO);

        [$status, $corpo] = $this->pedir($c, 'GET', '/portal');
        self::assertSame(200, $status);
        self::assertStringContainsString('Nada pendente', $corpo);
        // E a divulgação pública não oferece um caminho que não existe.
        self::assertStringContainsString('procure a secretaria', $this->pedir($c, 'GET', '/eventos/1')[1]);
    }

    private function entrar(): ContainerInterface
    {
        $container = $this->subir(self::modulos());
        $this->agirComo($container, self::ASSOCIADO);

        return $container;
    }

    /**
     * @param array<string,string> $corpo
     * @return array{int, string, string}
     */
    private function pedir(ContainerInterface $container, string $metodo, string $caminho, array $corpo = []): array
    {
        $resposta = $container->get(HttpKernel::class)->handle(
            (new ServerRequest($metodo, $caminho, ['Sec-Fetch-Site' => 'same-origin']))->withParsedBody($corpo)
        );

        return [$resposta->getStatusCode(), (string) $resposta->getBody(), $resposta->getHeaderLine('Location')];
    }
}
