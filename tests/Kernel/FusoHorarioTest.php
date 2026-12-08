<?php

declare(strict_types=1);

namespace Clube\Tests\Kernel;

use Clube\Kernel\Application;
use Clube\Modules\Eventos\Application\EntradaEvento;
use Clube\Modules\Eventos\Domain\Dinheiro;
use Clube\Modules\Eventos\Domain\Evento;
use Clube\Modules\Eventos\Domain\SituacaoEvento;
use PHPUnit\Framework\TestCase;

final class FusoHorarioTest extends TestCase
{
    private string $fusoOriginal;

    protected function setUp(): void
    {
        $this->fusoOriginal = date_default_timezone_get();
        date_default_timezone_set('UTC'); // servidor em UTC
    }

    protected function tearDown(): void
    {
        date_default_timezone_set($this->fusoOriginal);
    }

    public function testPrazoDeInscricaoSegueAHoraDoClubeMesmoComServidorEmUtc(): void
    {
        Application::bootstrap(dirname(__DIR__, 2));
        self::assertSame('America/Sao_Paulo', date_default_timezone_get());

        $evento = new Evento(
            id: null,
            titulo: 'Torneio',
            inicioEm: EntradaEvento::dataObrigatoria('2027-01-10T09:00'),
            taxaAssociado: Dinheiro::zero(),
            taxaConvidado: Dinheiro::zero(),
            inscricoesAte: EntradaEvento::dataOpcional('2027-01-05T18:00'),
            situacao: SituacaoEvento::Publicado,
        );

        // 18h no clube = 21h UTC. Antes da correção, encerrava às 15h do clube.
        self::assertTrue($evento->inscricoesAbertas(new \DateTimeImmutable('2027-01-05T20:59:00Z')));
        self::assertFalse($evento->inscricoesAbertas(new \DateTimeImmutable('2027-01-05T21:01:00Z')));
    }
}
