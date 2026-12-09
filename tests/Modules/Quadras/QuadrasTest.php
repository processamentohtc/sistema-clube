<?php

declare(strict_types=1);

namespace Clube\Tests\Modules\Quadras;

use Clube\Kernel\Http\HttpKernel;
use Clube\Modules\Quadras\Domain\HoraDoDia;
use Clube\Modules\Quadras\Domain\QuadraRepository;
use Clube\Tests\Arquitetura\SistemaCompletoTestCase;
use Nyholm\Psr7\ServerRequest;
use PHPUnit\Framework\Attributes\DataProvider;
use Psr\Container\ContainerInterface;

final class QuadrasTest extends SistemaCompletoTestCase
{
    private ContainerInterface $container;
    private QuadraRepository $quadras;
    private string $ultimaTela = '';

    protected function setUp(): void
    {
        parent::setUp();
        $this->container = $this->subir(self::modulos());
        $this->quadras = $this->container->get(QuadraRepository::class);
        $this->agirComo($this->container, 'admin@clube.test');
    }

    public function testCadastraProcuraAlteraEExclui(): void
    {
        self::assertSame([303, '/gestao/quadras'], $this->enviar('/gestao/quadras', self::campos('Exemplo Ágil'))); // aceito
        $criado = $this->quadras->procurar('exemplo agil', 1)->itens[0] ?? null; // acha sem acento
        self::assertNotNull($criado);
        self::assertStringContainsString('Exemplo Ágil', $this->abrir('/gestao/quadras'));

        $endereco = '/gestao/quadras/' . $criado->id();
        self::assertSame(303, $this->enviar($endereco, self::campos('Exemplo Novo'))[0]);
        self::assertSame('Exemplo Novo', $this->quadras->porId((int) $criado->id())?->nome());

        self::assertSame(303, $this->enviar($endereco . '/excluir')[0]);
        self::assertNull($this->quadras->porId((int) $criado->id()));
        self::assertSame(404, $this->enviar($endereco, self::campos('Voltei'))[0]);
        self::assertSame(303, $this->enviar('/gestao/quadras', self::campos('Exemplo Novo'))[0], 'O nome de uma excluída fica livre.');
    }

    public function testNaoRepeteNome(): void
    {
        $this->enviar('/gestao/quadras', self::campos('Exemplo Ágil'));

        self::assertSame(200, $this->enviar('/gestao/quadras', self::campos(' EXEMPLO AGIL '))[0], 'Volta ao formulário com o erro.');
        self::assertSame(1, $this->quadras->procurar('exemplo', 1)->total);
    }

    public function testHorarioDaQuadra(): void
    {
        self::assertSame(303, $this->enviar('/gestao/quadras', self::campos('Central', abre: '7h30', fecha: '11:00', duracao: '90', descricao: 'Saibro'))[0]);
        $quadra = $this->quadras->procurar('central', 1)->itens[0];
        self::assertSame(['7h30', '9h'], array_map(static fn (HoraDoDia $h): string => $h->rotulo(), $quadra->horarios()), 'A última termina até fechar.');
        self::assertSame('Saibro', $quadra->descricao());
        self::assertTrue($quadra->aceitaReservas());
        self::assertTrue($quadra->comecaAs(HoraDoDia::deTexto('9h')));
        self::assertFalse($quadra->comecaAs(HoraDoDia::deTexto('8h')));
        self::assertStringContainsString('das 7h30 às 11h · reservas de 1 hora e meia', $this->abrir('/gestao/quadras'));

        $sem = self::campos('Central', abre: '7h30', fecha: '11:00', duracao: '90');
        unset($sem['aceita_reservas']);
        self::assertSame(303, $this->enviar('/gestao/quadras/' . $quadra->id(), $sem)[0]);
        self::assertFalse($this->quadras->porId((int) $quadra->id())?->aceitaReservas());
        self::assertStringContainsString('Sem novas reservas', $this->abrir('/gestao/quadras'));
    }

    /**
     * @param array<string,string> $campos
     */
    #[DataProvider('horariosQueNaoServem')]
    public function testHorarioQueNaoServeVoltaComOMotivo(array $campos, string $motivo): void
    {
        [$status] = $this->enviar('/gestao/quadras', $campos + self::campos('Torta'));

        self::assertSame(200, $status);
        self::assertStringContainsString($motivo, $this->ultimaTela);
        self::assertSame(0, $this->quadras->procurar('torta', 1)->total);
    }

    /**
     * @return iterable<string, array{array<string,string>, string}>
     */
    public static function horariosQueNaoServem(): iterable
    {
        yield 'fecha antes de abrir' => [['abre' => '20h', 'fecha' => '8h'], 'fechar depois de abrir'];
        yield 'não cabe nenhuma' => [['abre' => '8h', 'fecha' => '9h', 'duracao' => '120'], 'não cabe nenhuma reserva'];
        yield 'quarto de hora' => [['abre' => '8h15'], 'meias horas'];
        yield 'hora que não existe' => [['fecha' => '25h'], 'entre 0h e 24h'];
        yield 'texto' => [['abre' => 'cedo'], 'Escreva a hora assim'];
        yield 'duração fora da lista' => [['duracao' => '45'], 'Escolha uma das opções'];
    }

    public function testHoraDoDiaEntendeComoAsPessoasEscrevem(): void
    {
        foreach (['7' => '7h', '7h' => '7h', '07:00' => '7h', '7h30' => '7h30', '7:30' => '7h30', ' 19 H ' => '19h', '24h' => '24h', '0h' => '0h'] as $escrito => $lido) {
            self::assertSame($lido, HoraDoDia::deTexto((string) $escrito)->rotulo(), (string) $escrito);
        }
        self::assertSame('07:30', HoraDoDia::deTexto('7h30')->texto());
    }

    public function testQuemNaoTemPermissaoNaoEntra(): void
    {
        $this->agirComo($this->container, 'carlos@clube.test');

        self::assertSame(403, $this->enviar('/gestao/quadras', self::campos('Invasão'))[0]);
        self::assertSame(0, $this->quadras->procurar('invasao', 1)->total);
    }

    /**
     * @return array<string,string>
     */
    private static function campos(string $nome, string $abre = '7h', string $fecha = '22h', string $duracao = '60', string $descricao = ''): array
    {
        return ['nome' => $nome, 'abre' => $abre, 'fecha' => $fecha, 'duracao' => $duracao, 'aceita_reservas' => '1', 'descricao' => $descricao];
    }

    /**
     * @param array<string,string> $campos
     * @return array{int, string} status e destino
     */
    private function enviar(string $endereco, array $campos = []): array
    {
        $resposta = $this->container->get(HttpKernel::class)->handle(
            (new ServerRequest('POST', $endereco, ['Sec-Fetch-Site' => 'same-origin']))->withParsedBody($campos)
        );

        $this->ultimaTela = (string) $resposta->getBody();

        return [$resposta->getStatusCode(), $resposta->getHeaderLine('Location')];
    }

    private function abrir(string $endereco): string
    {
        return (string) $this->container->get(HttpKernel::class)->handle(new ServerRequest('GET', $endereco))->getBody();
    }
}
