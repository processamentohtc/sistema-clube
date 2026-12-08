<?php

declare(strict_types=1);

namespace Clube\Tests\Modules\Eventos;

use Clube\Kernel\Http\HttpKernel;
use Clube\Modules\Eventos\Domain\Evento;
use Clube\Modules\Eventos\Domain\EventoRepository;
use Clube\Modules\Eventos\Domain\SituacaoEvento;
use Clube\Shared\Dinheiro;
use Clube\Tests\Arquitetura\SistemaCompletoTestCase;
use Nyholm\Psr7\ServerRequest;
use Psr\Container\ContainerInterface;

/**
 * A lista e a ficha de eventos, como a equipe usa.
 */
final class GestaoDeEventosTest extends SistemaCompletoTestCase
{
    private ContainerInterface $c;

    protected function setUp(): void
    {
        parent::setUp();
        $this->c = $this->subir(self::modulos());
        $this->agirComo($this->c, 'admin@clube.test');
    }

    public function testMostraOsProximosPrimeiroEOsAnterioresSeparados(): void
    {
        $this->criar('Festa Junina passada', '-40 days');
        $this->criar('Aulão de hoje', 'today');
        $this->criar('Baile distante', '+400 days');

        $proximos = $this->abrir('/gestao/eventos');
        self::assertStringNotContainsString('Festa Junina', $proximos);
        self::assertLessThan(strpos($proximos, 'Baile distante'), strpos($proximos, 'Aulão de hoje'), 'O mais próximo vem primeiro.');

        $anteriores = $this->abrir('/gestao/eventos', ['quando' => 'anteriores']);
        self::assertStringContainsString('Festa Junina', $anteriores);
        self::assertStringContainsString('Já aconteceu', $anteriores);
        self::assertStringNotContainsString('Aulão de hoje', $anteriores);
    }

    public function testBuscaAchaEmQualquerDataPeloTituloOuLocal(): void
    {
        $this->criar('Festa Junina passada', '-40 days', local: 'Salão Nobre');
        $this->criar('Baile distante', '+400 days', local: 'Salão Nobre');

        $corpo = $this->abrir('/gestao/eventos', ['busca' => 'salao nobre']);
        self::assertStringContainsString('Festa Junina', $corpo);
        self::assertStringContainsString('Baile distante', $corpo);
        self::assertStringContainsString('Nada encontrado', $this->abrir('/gestao/eventos', ['busca' => 'xadrez']));
    }

    public function testPublicaUmRascunhoComUmToque(): void
    {
        $id = $this->criar('Clínica de saque', '+30 days', SituacaoEvento::Rascunho);
        self::assertStringContainsString('Só a equipe vê este evento', $this->abrir('/gestao/eventos/' . $id));

        self::assertSame(302, $this->enviar('/gestao/eventos/' . $id . '/publicar')[0]);
        self::assertStringContainsString('Evento publicado.', $this->abrir('/gestao/eventos/' . $id));
        self::assertStringContainsString('Clínica de saque', $this->abrir('/eventos'));

        [$status, $corpo] = $this->enviar('/gestao/eventos/' . $id . '/publicar');
        self::assertSame(200, $status);
        self::assertStringContainsString('não é mais um rascunho', $corpo);
    }

    public function testNaoPublicaComADataJaPassadaNemRessuscitaCancelado(): void
    {
        $velho = $this->criar('Evento velho', '-3 days', SituacaoEvento::Rascunho);
        self::assertStringContainsString('já passou', $this->enviar('/gestao/eventos/' . $velho . '/publicar')[1]);

        $cancelado = $this->criar('Evento cancelado', '+3 days', SituacaoEvento::Cancelado);
        self::assertSame(200, $this->enviar('/gestao/eventos/' . $cancelado . '/publicar')[0]);
        self::assertSame(SituacaoEvento::Cancelado, $this->c->get(EventoRepository::class)->porId($cancelado)?->situacao());
    }

    private function criar(string $titulo, string $quando, SituacaoEvento $situacao = SituacaoEvento::Publicado, ?string $local = null): int
    {
        return $this->c->get(EventoRepository::class)->salvar(new Evento(
            id: null,
            titulo: $titulo,
            inicioEm: new \DateTimeImmutable($quando),
            taxaAssociado: new Dinheiro(0),
            taxaConvidado: new Dinheiro(0),
            local: $local,
            situacao: $situacao,
        ));
    }

    /**
     * @param array<string,string> $filtro
     */
    private function abrir(string $endereco, array $filtro = []): string
    {
        return (string) $this->c->get(HttpKernel::class)->handle((new ServerRequest('GET', $endereco))->withQueryParams($filtro))->getBody();
    }

    /**
     * @param array<string,mixed> $campos
     * @return array{int, string, string} status, corpo e destino
     */
    private function enviar(string $endereco, array $campos = []): array
    {
        $resposta = $this->c->get(HttpKernel::class)->handle(
            (new ServerRequest('POST', $endereco, ['Sec-Fetch-Site' => 'same-origin']))->withParsedBody($campos)
        );

        return [$resposta->getStatusCode(), (string) $resposta->getBody(), $resposta->getHeaderLine('Location')];
    }
}
