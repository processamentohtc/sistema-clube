<?php

declare(strict_types=1);

namespace Clube\Tests\Modules\Reservas;

use Clube\Kernel\Audit\AuditConnection;
use Clube\Kernel\Audit\AuditSubscriber;
use Clube\Kernel\Events\EventDispatcher;
use Clube\Kernel\Http\HttpKernel;
use Clube\Modules\Reservas\Application\CancelarReserva;
use Clube\Modules\Reservas\Domain\HorarioOcupado;
use Clube\Modules\Reservas\Domain\RegrasDeReserva;
use Clube\Modules\Reservas\Domain\RegrasDeReservaRepository;
use Clube\Modules\Reservas\Domain\Reserva;
use Clube\Modules\Reservas\Domain\ReservaRepository;
use Clube\Tests\Arquitetura\SistemaCompletoTestCase;
use Clube\Tests\RelogioDeTeste;
use Nyholm\Psr7\ServerRequest;
use Psr\Container\ContainerInterface;

/**
 * Agora são 13h de quarta, 9 de dezembro, no fuso em que os testes rodam. A Quadra 1 abre das 7h às 22h, com reservas de
 * 1 hora; a Quadra 3, das 8h às 20h, de 1 hora e meia. Amanhã, o associado Carlos (id 1) tem a
 * reserva 1, das 9h às 10h na Quadra 1, e a Quadra 2 tem uma aula das 7h às 9h (reserva 2).
 * Regras iniciais: 7 dias de antecedência, 2 reservas por vez, cancelar até 2 horas antes.
 */
final class ReservasTest extends SistemaCompletoTestCase
{
    private const string AMANHA = '2026-12-10';

    private ContainerInterface $c;
    private RelogioDeTeste $relogio;
    private ReservaRepository $reservas;

    protected function setUp(): void
    {
        parent::setUp();
        $this->relogio = new RelogioDeTeste('2026-12-09 13:00:00');
        $this->c = $this->subir(self::modulos(), $this->relogio);
        $this->c->get(AuditSubscriber::class)->subscribe($this->c->get(EventDispatcher::class));
        $this->reservas = $this->c->get(ReservaRepository::class);
    }

    public function testAssociadoEscolheConfirmaECancela(): void
    {
        $this->agirComo($this->c, 'carlos@clube.test');
        $horarios = $this->abrir('/portal/reservas/horarios', ['dia' => self::AMANHA]);
        self::assertStringContainsString(self::link(1, '08:00'), $horarios);
        self::assertStringNotContainsString(self::link(1, '09:00'), $horarios, 'Ocupado: não é oferecido.');
        self::assertStringNotContainsString(self::link(2, '07:00'), $horarios, 'Aula: não é oferecido.');
        self::assertStringNotContainsString(self::link(3, '09:30'), $horarios, 'Cruza com a reserva dele das 9h: não é oferecido.');
        self::assertStringContainsString(self::link(3, '11:00'), $horarios);
        self::assertStringNotContainsString(self::link(1, '08:00', '2026-12-09'), $this->abrir('/portal/reservas/horarios'), 'Hoje às 8h já passou.');

        self::assertStringContainsString('Confirmar reserva', $this->abrir('/portal/reservas/nova', ['quadra' => '1', 'inicio' => self::AMANHA . 'T08:00']));
        [$status, , $destino] = $this->enviar('/portal/reservas', ['quadra' => '1', 'inicio' => self::AMANHA . 'T08:00']);
        self::assertSame(303, $status);
        self::assertMatchesRegularExpression('#^/portal/reservas/\d+$#', $destino);
        $tela = $this->abrir($destino);
        self::assertStringContainsString('Reserva feita.', $tela);
        self::assertStringContainsString('Quinta, 10 de dezembro, das 8h às 9h', $tela);
        self::assertSame('Reservou Quadra 1, 10/12/2026, das 8h às 9h.', $this->ultimaFrase());
        self::assertStringContainsString('Quadra reservada', $this->abrir('/portal'), 'Aparece no início do portal.');

        [$status, , $volta] = $this->enviar($destino . '/cancelar');
        self::assertSame([303, '/portal/reservas'], [$status, $volta]);
        self::assertFalse($this->reservas->porId((int) basename($destino))?->estaAtiva());
        self::assertSame('Cancelou a própria reserva de Quadra 1, 10/12/2026, das 8h às 9h.', $this->ultimaFrase());
        self::assertSame(303, $this->enviar('/portal/reservas', ['quadra' => '1', 'inicio' => self::AMANHA . 'T08:00'])[0], 'O horário ficou livre de novo.');
    }

    public function testRegrasDoAssociado(): void
    {
        $this->agirComo($this->c, 'carlos@clube.test');
        $recusa = fn (string $quadra, string $inicio): string => $this->enviar('/portal/reservas', ['quadra' => $quadra, 'inicio' => $inicio])[1];

        self::assertStringContainsString('já passou', $recusa('1', '2026-12-09T09:00'));
        self::assertStringContainsString('até 7 dias de antecedência', $recusa('1', '2026-12-17T08:00'));
        self::assertSame(303, $this->enviar('/portal/reservas', ['quadra' => '1', 'inicio' => '2026-12-16T21:00'])[0], 'O sétimo dia ainda vale.');
        self::assertStringContainsString('Você já tem 2 reservas marcadas', $recusa('1', '2026-12-11T08:00'));

        $this->c->get(RegrasDeReservaRepository::class)->salvar(new RegrasDeReserva(7, 5, 2));
        self::assertStringContainsString('Escolha um dos horários', $recusa('1', '2026-12-11T08:30'));
        self::assertStringContainsString('Escolha um dos horários', $recusa('3', '2026-12-11T09:00'), 'A Quadra 3 começa às 8h e às 9h30.');
        self::assertStringContainsString('Escolha um dos horários', $recusa('1', '2026-12-11T06:00'), 'Antes de abrir.');
        self::assertStringContainsString('Você já tem uma reserva neste horário', $recusa('2', self::AMANHA . 'T09:00'));
        self::assertStringContainsString('acabou de ser reservado', $recusa('2', self::AMANHA . 'T08:00'), 'A aula ocupa.');
        self::assertSame(404, $this->enviar('/portal/reservas', ['quadra' => '1', 'inicio' => 'amanhã'])[0]);
        self::assertSame(404, $this->enviar('/portal/reservas', ['quadra' => '99', 'inicio' => self::AMANHA . 'T08:00'])[0]);

        $this->agirComo($this->c, 'admin@clube.test');
        $sem = ['nome' => 'Quadra 1', 'abre' => '7h', 'fecha' => '22h', 'duracao' => '60'];
        self::assertSame(303, $this->enviar('/gestao/quadras/1', $sem)[0]);
        $this->agirComo($this->c, 'carlos@clube.test');
        self::assertStringContainsString('não está recebendo reservas', $recusa('1', '2026-12-11T08:00'));
        self::assertStringNotContainsString('Quadra 1', $this->abrir('/portal/reservas/horarios', ['dia' => '2026-12-11']));
    }

    public function testCancelaSoAtePrazoESoAsProprias(): void
    {
        $this->agirComo($this->c, 'carlos@clube.test');
        self::assertSame(404, $this->enviar('/portal/reservas/2/cancelar')[0], 'A aula não é dele.');
        self::assertSame(404, $this->abrir('/portal/reservas/2', status: true));
        try {
            $this->c->get(CancelarReserva::class)->executar(2, 1); // a API e outras portas chegam aqui sem passar pela tela
            self::fail('O caso de uso também confere o dono.');
        } catch (\DomainException $e) {
            self::assertSame('Não encontramos esta reserva na sua conta.', $e->getMessage());
        }

        $this->relogio->avancar((int) ((new \DateTimeImmutable('2026-12-10 07:30:00'))->getTimestamp() - $this->relogio->now()->getTimestamp()));
        $this->agirComo($this->c, 'carlos@clube.test'); // a sessão terminou durante a noite
        $tela = $this->abrir('/portal/reservas/1');
        self::assertStringContainsString('O prazo para cancelar por aqui terminou', $tela);
        self::assertStringNotContainsString('Cancelar reserva', $tela);
        self::assertStringContainsString('Faltam menos de 2 horas', $this->enviar('/portal/reservas/1/cancelar')[1]);
        self::assertTrue($this->reservas->porId(1)?->estaAtiva());
    }

    public function testOBancoNaoAceitaDoisNoMesmoHorario(): void
    {
        $nove = new \DateTimeImmutable(self::AMANHA . ' 09:00');

        try {
            $this->reservas->reservar(new Reserva(null, 1, $nove->modify('-30 minutes'), $nove->modify('+1 hour'), 1));
            self::fail('Começar antes não escapa: a meia hora das 9h já está ocupada.');
        } catch (HorarioOcupado) {
        }
        self::assertCount(1, $this->reservas->ativasEntre($nove, $nove->modify('+1 hour'), 1), 'Nada sobrou da tentativa.');

        $this->reservas->reservar(new Reserva(null, 1, $nove->modify('+1 hour'), $nove->modify('+2 hours'), 1)); // logo depois, pode
        $this->reservas->cancelar(1);
        $this->reservas->reservar(new Reserva(null, 1, $nove, $nove->modify('+1 hour'), 1)); // cancelada, libera
        self::assertCount(2, $this->reservas->ativasEntre($nove, $nove->modify('+2 hours'), 1));
    }

    public function testEquipeVeOdiaReservaBloqueiaECancela(): void
    {
        $this->agirComo($this->c, 'admin@clube.test');
        $agenda = $this->abrir('/gestao/reservas', ['dia' => self::AMANHA]);
        self::assertStringContainsString('Carlos Andrade', $agenda);
        self::assertStringContainsString('Aula de tênis</a>', $agenda);
        self::assertStringContainsString('Das 7h às 9h', $agenda);
        self::assertStringContainsString('aria-label="Reservar Quadra 1, das 8h às 9h"', $agenda);

        self::assertStringNotContainsString('Carlos Andrade', $this->abrir('/gestao/reservas/nova', ['quadra' => '1', 'inicio' => self::AMANHA . 'T08:00']), 'Sem procurar, ninguém.');
        self::assertStringContainsString('Reservar para Carlos Andrade', $this->abrir('/gestao/reservas/nova', ['quadra' => '1', 'inicio' => self::AMANHA . 'T08:00', 'busca' => 'carlos']));
        [$status, , $destino] = $this->enviar('/gestao/reservas', ['quadra' => '1', 'inicio' => self::AMANHA . 'T08:00', 'associado_id' => '1']);
        self::assertSame(303, $status);
        self::assertStringContainsString('Reserva feita para Carlos Andrade.', $this->abrir($destino));
        self::assertSame('Reservou Quadra 1, 10/12/2026, das 8h às 9h para Carlos Andrade.', $this->ultimaFrase());
        self::assertStringContainsString('Carlos Andrade já tem 2 reservas', $this->enviar('/gestao/reservas', ['quadra' => '1', 'inicio' => self::AMANHA . 'T11:00', 'associado_id' => '1'])[1]);

        // Bloquear não passa por cima de ninguém.
        $bloqueio = ['quadra' => '1', 'dia' => self::AMANHA, 'de' => '8h', 'ate' => '12h', 'motivo' => 'Torneio interno'];
        self::assertStringContainsString('Há 2 reservas neste intervalo (8h, 9h)', $this->enviar('/gestao/reservas/bloquear', $bloqueio)[1]);
        self::assertSame(303, $this->enviar('/gestao/reservas/bloquear', ['de' => '10h'] + $bloqueio)[0]);
        self::assertSame('Bloqueou Quadra 1, 10/12/2026, das 10h às 12h: Torneio interno.', $this->ultimaFrase());
        self::assertStringContainsString('Torneio interno</a>', $this->abrir('/gestao/reservas', ['dia' => self::AMANHA]));

        // Cancelar exige o motivo, e fica na auditoria como algo que merece atenção.
        self::assertStringContainsString('Cancelar a reserva de Carlos Andrade?', $this->abrir('/gestao/reservas/1/cancelar'));
        self::assertSame(200, $this->enviar('/gestao/reservas/1/cancelar')[0], 'Sem motivo, volta.');
        self::assertTrue($this->reservas->porId(1)?->estaAtiva());
        self::assertSame(303, $this->enviar('/gestao/reservas/1/cancelar', ['justificativa' => 'Chuva forte, quadra alagada.'])[0]);
        self::assertSame('Cancelou a reserva de Carlos Andrade, de Quadra 1, 10/12/2026, das 9h às 10h.', $this->ultimaFrase());
        self::assertSame(1, (int) $this->ultimo('sensivel'));
        self::assertSame(303, $this->enviar('/gestao/reservas/2/cancelar', ['justificativa' => 'A aula foi desmarcada.'])[0]);
        self::assertSame('Liberou o horário bloqueado de Quadra 2, 10/12/2026, das 7h às 9h.', $this->ultimaFrase());
    }

    public function testRegrasPelaTela(): void
    {
        $this->agirComo($this->c, 'admin@clube.test');
        self::assertSame(303, $this->enviar('/gestao/reservas/regras', ['dias_de_antecedencia' => '3', 'reservas_por_associado' => '1', 'cancelar_ate_horas' => '0'])[0]);
        $regras = $this->c->get(RegrasDeReservaRepository::class)->atuais();
        self::assertSame([3, 1, 0], [$regras->diasDeAntecedencia, $regras->reservasPorAssociado, $regras->cancelarAteHoras]);
        self::assertSame('Alterou as regras das reservas de quadra.', $this->ultimaFrase());
        self::assertStringContainsString('entre 1 e 20', $this->enviar('/gestao/reservas/regras', ['dias_de_antecedencia' => '3', 'reservas_por_associado' => '0', 'cancelar_ate_horas' => '0'])[1]);

        $this->agirComo($this->c, 'carlos@clube.test');
        self::assertStringContainsString('até 1 reserva ao mesmo tempo, reservar com até 3 dias', preg_replace('/\s+/', ' ', $this->abrir('/portal/reservas')) ?? '');
    }

    public function testQuemNaoPodeNaoEntra(): void
    {
        $this->agirComo($this->c, 'carlos@clube.test');
        self::assertSame(403, $this->abrir('/gestao/reservas', status: true));
        self::assertSame(403, $this->enviar('/gestao/reservas/bloquear', ['quadra' => '1', 'dia' => self::AMANHA, 'de' => '8h', 'ate' => '9h', 'motivo' => 'x'])[0]);

        $this->agirComo($this->c, null);
        self::assertNotSame(200, $this->abrir('/portal/reservas', status: true));
    }

    public function testExcluirAQuadraCancelaAsReservasDela(): void
    {
        $this->agirComo($this->c, 'admin@clube.test');
        self::assertSame(303, $this->enviar('/gestao/quadras/1/excluir')[0]);

        self::assertFalse($this->reservas->porId(1)?->estaAtiva());
        self::assertTrue($this->reservas->porId(2)?->estaAtiva(), 'A aula é de outra quadra.');
        $frases = $this->c->get(AuditConnection::class)->db()->fetchFirstColumn("SELECT descricao FROM registros_auditoria WHERE tipo = 'dominio'");
        self::assertContains('Cancelou a reserva de Carlos Andrade, de Quadra 1, 10/12/2026, das 9h às 10h.', $frases);
    }

    public function testCopiaDosDadosLevaAsReservas(): void
    {
        $this->agirComo($this->c, 'carlos@clube.test');
        $resposta = $this->c->get(HttpKernel::class)->handle(new ServerRequest('GET', '/portal/meus-dados.json'));
        self::assertSame(200, $resposta->getStatusCode());
        self::assertStringContainsString('"reservas"', (string) $resposta->getBody());
        self::assertStringContainsString('Quadra 1', (string) $resposta->getBody());
    }

    private static function link(int $quadra, string $hora, string $dia = self::AMANHA): string
    {
        return 'href="/portal/reservas/nova?' . htmlspecialchars(http_build_query(['quadra' => $quadra, 'inicio' => $dia . 'T' . $hora])) . '"';
    }

    private function ultimaFrase(): string
    {
        return (string) $this->ultimo('descricao');
    }

    private function ultimo(string $coluna): mixed
    {
        return $this->c->get(AuditConnection::class)->db()
            ->fetchOne("SELECT {$coluna} FROM registros_auditoria WHERE tipo = 'dominio' ORDER BY id DESC LIMIT 1");
    }

    /**
     * @param array<string,string> $filtro
     */
    private function abrir(string $endereco, array $filtro = [], bool $status = false): string|int
    {
        $resposta = $this->c->get(HttpKernel::class)->handle((new ServerRequest('GET', $endereco))->withQueryParams($filtro));

        return $status ? $resposta->getStatusCode() : (string) $resposta->getBody();
    }

    /**
     * @param array<string,string> $campos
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
