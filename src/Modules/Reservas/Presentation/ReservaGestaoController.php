<?php

declare(strict_types=1);

namespace Clube\Modules\Reservas\Presentation;

use Clube\Kernel\Auth\Recados;
use Clube\Kernel\Entrada\Aceito;
use Clube\Kernel\Entrada\Entrada;
use Clube\Kernel\Entrada\EntradaInvalida;
use Clube\Kernel\Entrada\Leitor;
use Clube\Kernel\Http\NaoEncontrado;
use Clube\Modules\Associados\Domain\AssociadoRepository;
use Clube\Modules\Quadras\Domain\HoraDoDia;
use Clube\Modules\Quadras\Domain\Quadra;
use Clube\Modules\Quadras\Domain\QuadraRepository;
use Clube\Modules\Reservas\Application\BloquearHorario;
use Clube\Modules\Reservas\Application\CancelarPelaEquipe;
use Clube\Modules\Reservas\Application\HoraDoClube;
use Clube\Modules\Reservas\Application\ReservarHorario;
use Clube\Modules\Reservas\Application\SalvarRegras;
use Clube\Modules\Reservas\Domain\RegrasDeReserva;
use Clube\Modules\Reservas\Domain\RegrasDeReservaRepository;
use Clube\Modules\Reservas\Domain\Reserva;
use Clube\Modules\Reservas\Domain\ReservaRepository;
use Nyholm\Psr7\Factory\Psr17Factory;
use Psr\Clock\ClockInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Twig\Environment;

/**
 * A agenda das quadras para a equipe: ver o dia, reservar por quem ligou, bloquear,
 * cancelar com motivo e ajustar as regras.
 */
final class ReservaGestaoController
{
    public function __construct(
        private readonly Environment $twig,
        private readonly AgendaDeQuadras $agenda,
        private readonly ReservaRepository $reservas,
        private readonly QuadraRepository $quadras,
        private readonly RegrasDeReservaRepository $regras,
        private readonly AssociadoRepository $associados,
        private readonly ReservarHorario $reservar,
        private readonly CancelarPelaEquipe $cancelar,
        private readonly BloquearHorario $bloquear,
        private readonly SalvarRegras $salvarRegras,
        private readonly Recados $recados,
        private readonly ClockInterface $relogio,
        private readonly Psr17Factory $psr17,
    ) {
    }

    /**
     * @param array<string,string> $vars
     */
    public function agenda(ServerRequestInterface $request, array $vars = []): string
    {
        $dia = $this->diaPedido($request);

        return $this->twig->render('@Reservas/gestao_agenda.html.twig', [
            'dia' => $dia,
            'dias' => $this->agenda->diasDaEquipe($dia),
            'quadras' => $this->agenda->doDia($dia),
        ]);
    }

    /**
     * @param array<string,string> $vars
     */
    public function escolherAssociado(ServerRequestInterface $request, array $vars = []): string
    {
        [$termo, $pagina] = Entrada::daLista($request);

        return $this->telaDeEscolha(HorarioPedido::doEndereco($request), $termo, $pagina);
    }

    /**
     * @param array<string,string> $vars
     */
    public function reservarPara(ServerRequestInterface $request, array $vars = []): string|ResponseInterface
    {
        $entrada = Entrada::doFormulario($request);
        $pedido = HorarioPedido::de($entrada);

        try {
            $associadoId = $entrada->ler(static fn (Leitor $l): int => $l->inteiroOpcional('associado_id', 'Associado', 1, PHP_INT_MAX) ?? 0);
            $associado = $this->associados->porId($associadoId) ?? throw new \DomainException('Escolha um associado da lista.');
            $id = $this->reservar->executar($pedido->quadraId, $pedido->inicio, $associadoId, $associado->nome());
        } catch (\DomainException | \InvalidArgumentException $e) {
            return $this->telaDeEscolha($pedido, '', 1, $e->getMessage());
        }
        $this->recados->deixar('Reserva feita para ' . $associado->nome() . '.');

        return $this->redirecionar('/gestao/reservas/' . $id);
    }

    /**
     * @param array<string,string> $vars
     */
    public function ver(ServerRequestInterface $request, array $vars): string
    {
        $reserva = $this->reserva($vars);
        $associadoId = $reserva->associadoId();

        return $this->twig->render('@Reservas/gestao_reserva.html.twig', [
            'reserva' => $reserva,
            'quadra' => $this->quadras->porId($reserva->quadraId())?->nome() ?? 'Quadra excluída',
            'quando' => $this->agenda->quando($reserva),
            'associado' => $associadoId === null ? null : $this->associados->porId($associadoId),
            'pode_cancelar' => $reserva->estaAtiva() && !$reserva->jaTerminou(HoraDoClube::agora($this->relogio)),
        ]);
    }

    /**
     * @param array<string,string> $vars
     */
    public function pedirCancelamento(ServerRequestInterface $request, array $vars): string
    {
        return $this->telaDeCancelamento($this->reserva($vars), []);
    }

    /**
     * @param array<string,string> $vars
     */
    public function cancelarReserva(ServerRequestInterface $request, array $vars): string|ResponseInterface
    {
        $reserva = $this->reserva($vars);
        $entrada = Entrada::doFormulario($request);

        try {
            $this->cancelar->executar((int) $reserva->id(), $entrada->ler(static fn (Leitor $l): string => $l->justificativa()));
        } catch (\DomainException | \InvalidArgumentException $e) {
            return $this->telaDeCancelamento($reserva, $entrada->valores(), $e->getMessage(), $entrada->erros());
        }
        $this->recados->deixar($reserva->ehBloqueio() ? 'Horário liberado.' : 'Reserva cancelada. O sistema ainda não avisa a pessoa: avise você, por favor.');

        return $this->redirecionar('/gestao/reservas?dia=' . $reserva->inicio()->format('Y-m-d'));
    }

    /**
     * @param array<string,string> $vars
     */
    public function formularioDeBloqueio(ServerRequestInterface $request, array $vars = []): string
    {
        $valores = ['dia' => $this->diaPedido($request)->format('Y-m-d')];
        try {
            $quadra = Entrada::doEndereco($request)->ler(static fn (Leitor $l): ?int => $l->inteiroOpcional('quadra', 'Quadra', 1, PHP_INT_MAX));
            if ($quadra !== null) {
                $valores['quadra'] = (string) $quadra;
            }
        } catch (EntradaInvalida) {
            // sem quadra escolhida
        }

        return $this->telaDeBloqueio($valores);
    }

    /**
     * @param array<string,string> $vars
     */
    public function bloquearHorario(ServerRequestInterface $request, array $vars = []): string|ResponseInterface
    {
        $entrada = Entrada::doFormulario($request);
        $quadras = array_map(static fn (Quadra $q): string => (string) $q->id(), $this->quadras->todas());

        try {
            $campos = $entrada->ler(static fn (Leitor $l): array => [
                'quadra' => (int) $l->opcao('quadra', 'Quadra', $quadras, ''),
                'dia' => $l->diaOpcional('dia', 'Dia'),
                'de' => $l->texto('de', 'Das', 10, new Aceito(HoraDoDia::deTexto(...))),
                'ate' => $l->texto('ate', 'Até', 10, new Aceito(HoraDoDia::deTexto(...))),
                'motivo' => $l->texto('motivo', 'Motivo', Reserva::MOTIVO_MAXIMO),
            ]);
            if ($campos['dia'] === null || $campos['quadra'] === 0) {
                throw new \DomainException('Escolha a quadra e o dia.');
            }
            $this->bloquear->executar($campos['quadra'], $campos['dia'], HoraDoDia::deTexto($campos['de']), HoraDoDia::deTexto($campos['ate']), $campos['motivo']);
        } catch (\DomainException | \InvalidArgumentException $e) {
            return $this->telaDeBloqueio($entrada->valores(), $e->getMessage(), $entrada->erros());
        }
        $this->recados->deixar('Horário bloqueado.');

        return $this->redirecionar('/gestao/reservas?dia=' . $campos['dia']->format('Y-m-d'));
    }

    /**
     * @param array<string,string> $vars
     */
    public function formularioDeRegras(ServerRequestInterface $request, array $vars = []): string
    {
        $regras = $this->regras->atuais();

        return $this->telaDeRegras([
            'dias_de_antecedencia' => (string) $regras->diasDeAntecedencia,
            'reservas_por_associado' => (string) $regras->reservasPorAssociado,
            'cancelar_ate_horas' => (string) $regras->cancelarAteHoras,
        ]);
    }

    /**
     * @param array<string,string> $vars
     */
    public function salvarRegras(ServerRequestInterface $request, array $vars = []): string|ResponseInterface
    {
        $entrada = Entrada::doFormulario($request);

        try {
            $this->salvarRegras->executar($entrada->ler(static fn (Leitor $l): RegrasDeReserva => new RegrasDeReserva(
                (int) $l->inteiroOpcional('dias_de_antecedencia', 'Dias de antecedência', ...RegrasDeReserva::DIAS),
                (int) $l->inteiroOpcional('reservas_por_associado', 'Reservas ao mesmo tempo', ...RegrasDeReserva::RESERVAS),
                (int) $l->inteiroOpcional('cancelar_ate_horas', 'Cancelar até', ...RegrasDeReserva::HORAS),
            )));
        } catch (\DomainException | \InvalidArgumentException $e) {
            return $this->telaDeRegras($entrada->valores(), $e->getMessage(), $entrada->erros());
        }
        $this->recados->deixar('Regras salvas. Valem a partir de agora; as reservas já feitas continuam.');

        return $this->redirecionar('/gestao/reservas');
    }

    private function diaPedido(ServerRequestInterface $request): \DateTimeImmutable
    {
        try {
            $dia = Entrada::doEndereco($request)->ler(static fn (Leitor $l): ?\DateTimeImmutable => $l->diaOpcional('dia', 'Dia'));
        } catch (EntradaInvalida) {
            $dia = null;
        }

        return $dia ?? HoraDoClube::hoje($this->relogio);
    }

    private function telaDeEscolha(HorarioPedido $pedido, string $termo, int $pagina, ?string $erro = null): string
    {
        $quadra = $this->quadras->porId($pedido->quadraId) ?? throw new NaoEncontrado('Não encontramos esta quadra.');

        return $this->twig->render('@Reservas/gestao_reservar.html.twig', [
            'quadra' => $quadra,
            'pedido' => $pedido->campos(),
            'dia' => $pedido->inicio,
            'horario' => $this->agenda->horario($pedido->inicio, $pedido->inicio->modify(sprintf('+%d minutes', $quadra->duracao()))),
            'termo' => $termo,
            'pagina' => $termo === '' ? null : $this->associados->procurar($termo, null, $pagina),
            'erro' => $erro,
        ]);
    }

    /**
     * @param array<string,mixed> $valores
     * @param array<string,string> $erros
     */
    private function telaDeCancelamento(Reserva $reserva, array $valores, ?string $erro = null, array $erros = []): string
    {
        $endereco = '/gestao/reservas/' . $reserva->id();
        $quadra = $this->quadras->porId($reserva->quadraId())?->nome() ?? 'Quadra excluída';
        $associadoId = $reserva->associadoId();
        $pessoa = $associadoId === null ? null : ($this->associados->porId($associadoId)?->nome() ?? 'associado excluído');

        return $this->twig->render('justificar.html.twig', $pessoa === null ? [
            'titulo' => 'Liberar este horário?',
            'explicacao' => sprintf('%s, %s. O horário volta a aceitar reservas.', $quadra, $this->agenda->quando($reserva)),
            'acao' => $endereco . '/cancelar',
            'botao' => 'Liberar horário',
            'perigoso' => false,
            'voltar' => $endereco,
            'valores' => $valores,
            'erro' => $erro,
            'erros' => $erros,
        ] : [
            'titulo' => 'Cancelar a reserva de ' . $pessoa . '?',
            'explicacao' => sprintf('%s, %s. O sistema ainda não avisa a pessoa: avise você.', $quadra, $this->agenda->quando($reserva)),
            'acao' => $endereco . '/cancelar',
            'botao' => 'Cancelar reserva',
            'voltar' => $endereco,
            'valores' => $valores,
            'erro' => $erro,
            'erros' => $erros,
        ]);
    }

    /**
     * @param array<string,mixed> $valores
     * @param array<string,string> $erros
     */
    private function telaDeBloqueio(array $valores, ?string $erro = null, array $erros = []): string
    {
        return $this->twig->render('@Reservas/gestao_bloquear.html.twig', [
            'quadras' => array_map(static fn (Quadra $q): array => ['valor' => (string) $q->id(), 'rotulo' => $q->nome()], $this->quadras->todas()),
            'valores' => $valores,
            'erro' => $erro,
            'erros' => $erros,
        ]);
    }

    /**
     * @param array<string,mixed> $valores
     * @param array<string,string> $erros
     */
    private function telaDeRegras(array $valores, ?string $erro = null, array $erros = []): string
    {
        return $this->twig->render('@Reservas/gestao_regras.html.twig', [
            'valores' => $valores,
            'erro' => $erro,
            'erros' => $erros,
        ]);
    }

    /**
     * @param array<string,string> $vars
     */
    private function reserva(array $vars): Reserva
    {
        return $this->reservas->porId((int) $vars['id']) ?? throw new NaoEncontrado('Não encontramos esta reserva.');
    }

    private function redirecionar(string $destino): ResponseInterface
    {
        return $this->psr17->createResponse(303)->withHeader('Location', $destino);
    }
}
