<?php

declare(strict_types=1);

namespace Clube\Tests\Modules\Inscricoes;

use Clube\Kernel\Config\Config;
use Clube\Kernel\Container\ContainerFactory;
use Clube\Kernel\Database\Connection;
use Clube\Kernel\Http\HttpKernel;
use Clube\Kernel\Module\ModuleManager;
use Clube\Kernel\Support\AvisosInternos;
use Clube\Modules\Eventos\Domain\Evento;
use Clube\Modules\Eventos\Domain\EventoRepository;
use Clube\Modules\Eventos\Domain\SituacaoEvento;
use Clube\Modules\Eventos\Infrastructure\SqlEventoRepository;
use Clube\Modules\Inscricoes\Domain\InscricaoRepository;
use Clube\Modules\Inscricoes\Infrastructure\SqlInscricoesBarradas;
use Clube\Modules\Inscricoes\InscricoesModule;
use Clube\Shared\Dinheiro;
use Clube\Tests\BancoDeTeste;
use Clube\Tests\RelogioDeTeste;
use Nyholm\Psr7\ServerRequest;
use PHPUnit\Framework\TestCase;

final class LimiteDeInscricoesPublicasTest extends TestCase
{
    public function testEnviosEmMassaSaoContidosSemAfetarOutroEndereco(): void
    {
        $raiz = dirname(__DIR__, 3);
        $container = ContainerFactory::create(new Config([
            'app' => ['name' => 'Clube', 'debug' => false],
            'database' => BancoDeTeste::vazio(),
            'seguranca' => ['inscricoes_publicas' => ['limite' => 2, 'janela_segundos' => 3600]],
        ], $raiz));
        BancoDeTeste::migrar($container->get(Connection::class));
        $container->get(ModuleManager::class)->register(InscricoesModule::class);

        $eventos = $container->get(EventoRepository::class);
        $eventoId = $eventos->salvar(new Evento(
            id: null,
            titulo: 'Torneio',
            inicioEm: new \DateTimeImmutable('2099-02-01 09:00'),
            taxaAssociado: Dinheiro::zero(),
            taxaConvidado: Dinheiro::zero(),
            situacao: SituacaoEvento::Publicado,
        ));
        $eventos->definirTokenConvite($eventoId, 'cvt_teste');

        $enviar = static fn (string $nome, string $ip): int => $container->get(HttpKernel::class)->handle(
            (new ServerRequest('POST', '/convite/cvt_teste', ['Sec-Fetch-Site' => 'same-origin'], null, '1.1', ['REMOTE_ADDR' => $ip]))
                ->withParsedBody(['nome' => $nome, 'consentimento' => '1'])
        )->getStatusCode();

        // Erro de preenchimento (200, formulário de volta) não gasta o limite.
        self::assertSame(200, $enviar('', '203.0.113.1'));
        self::assertSame(303, $enviar('Ana Souza', '203.0.113.1'));
        self::assertSame(303, $enviar('Beto Lima', '203.0.113.1'));
        self::assertSame([429, 429], [$enviar('Caio Reis', '203.0.113.1'), $enviar('Caio Reis', '203.0.113.1')]);
        self::assertSame(303, $enviar('Dora Melo', '198.51.100.7'));

        self::assertCount(3, $container->get(InscricaoRepository::class)->doEvento($eventoId));

        // A equipe fica sabendo, com o evento, a quantidade e o limite.
        $avisos = $container->get(AvisosInternos::class)->todos();
        self::assertCount(1, $avisos);
        self::assertStringContainsString('“Torneio”: 2 tentativas barradas', $avisos[0]->texto);
        self::assertStringContainsString('até 2 inscrições por hora', $avisos[0]->texto);
        self::assertSame('/gestao/eventos/' . $eventoId . '/inscricoes', $avisos[0]->endereco);
    }

    public function testOAvisoSomeDepoisDeUmDiaEAContagemRecomeca(): void
    {
        $conexao = BancoDeTeste::conexao();
        $relogio = new RelogioDeTeste('2026-12-08 12:00:00');
        $barradas = new SqlInscricoesBarradas($conexao, $relogio);
        $eventoId = (new SqlEventoRepository($conexao))->salvar(new Evento(
            id: null,
            titulo: 'Torneio',
            inicioEm: new \DateTimeImmutable('2099-02-01 09:00'),
            taxaAssociado: Dinheiro::zero(),
            taxaConvidado: Dinheiro::zero(),
        ));

        self::assertSame([], $barradas->recentes());
        $barradas->registrar($eventoId);
        $relogio->avancar(3600);
        $barradas->registrar($eventoId);
        self::assertSame(2, $barradas->recentes()[0]['vezes']);

        $relogio->avancar(86400);
        self::assertSame([], $barradas->recentes());

        $barradas->registrar($eventoId);
        self::assertSame(1, $barradas->recentes()[0]['vezes']);
    }
}
