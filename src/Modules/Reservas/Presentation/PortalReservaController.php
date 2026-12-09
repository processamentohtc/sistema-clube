<?php

declare(strict_types=1);

namespace Clube\Modules\Reservas\Presentation;

use Clube\Kernel\Auth\Recados;
use Clube\Kernel\Entrada\Entrada;
use Clube\Kernel\Entrada\EntradaInvalida;
use Clube\Kernel\Entrada\Leitor;
use Clube\Kernel\Http\NaoEncontrado;
use Clube\Modules\Quadras\Domain\QuadraRepository;
use Clube\Modules\Reservas\Application\CancelarReserva;
use Clube\Modules\Reservas\Application\HoraDoClube;
use Clube\Modules\Reservas\Application\ReservarHorario;
use Clube\Modules\Reservas\Domain\RegrasDeReservaRepository;
use Clube\Modules\Reservas\Domain\Reserva;
use Clube\Modules\Reservas\Domain\ReservaRepository;
use Nyholm\Psr7\Factory\Psr17Factory;
use Psr\Clock\ClockInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Twig\Environment;

/**
 * Reservas no PORTAL do associado. Escopo por dono: usa sempre o associado de quem entrou.
 *
 * Uma decisão por tela: as minhas reservas -> escolher dia e horário -> confirmar -> a reserva (cancelar).
 */
final class PortalReservaController
{
    public function __construct(
        private readonly Environment $twig,
        private readonly AgendaDeQuadras $agenda,
        private readonly ReservaRepository $reservas,
        private readonly QuadraRepository $quadras,
        private readonly RegrasDeReservaRepository $regras,
        private readonly ReservarHorario $reservar,
        private readonly CancelarReserva $cancelar,
        private readonly Recados $recados,
        private readonly ClockInterface $relogio,
        private readonly Psr17Factory $psr17,
    ) {
    }

    /**
     * @param array<string,string> $vars
     */
    public function minhas(ServerRequestInterface $request, array $vars = []): string
    {
        $proximas = $this->reservas->proximasDoAssociado($this->meuAssociadoId($request), HoraDoClube::agora($this->relogio));

        return $this->twig->render('@Reservas/portal_minhas.html.twig', [
            'reservas' => array_map(fn (Reserva $r): array => $this->resumo($r), $proximas),
            'regras' => $this->regras->atuais(),
        ]);
    }

    /**
     * @param array<string,string> $vars
     */
    public function horarios(ServerRequestInterface $request, array $vars = []): string
    {
        $pedido = null;
        try {
            $pedido = Entrada::doEndereco($request)->ler(static fn (Leitor $l): ?\DateTimeImmutable => $l->diaOpcional('dia', 'Dia'));
        } catch (EntradaInvalida) {
            // dia que não existe: mostra hoje
        }
        $dia = $this->agenda->diaDoAssociado($pedido);
        $regras = $this->regras->atuais();
        $minhas = $this->reservas->proximasDoAssociado($this->meuAssociadoId($request), HoraDoClube::agora($this->relogio));

        return $this->twig->render('@Reservas/portal_horarios.html.twig', [
            'dia' => $dia,
            'dias' => $this->agenda->diasDoAssociado(),
            'quadras' => $this->agenda->livres($dia, $minhas),
            'no_limite' => count($minhas) >= $regras->reservasPorAssociado,
            'regras' => $regras,
        ]);
    }

    /**
     * @param array<string,string> $vars
     */
    public function confirmar(ServerRequestInterface $request, array $vars = []): string
    {
        return $this->telaDeConfirmacao(HorarioPedido::doEndereco($request), null);
    }

    /**
     * @param array<string,string> $vars
     */
    public function reservar(ServerRequestInterface $request, array $vars = []): string|ResponseInterface
    {
        $pedido = HorarioPedido::de(Entrada::doFormulario($request));

        try {
            $id = $this->reservar->executar($pedido->quadraId, $pedido->inicio, $this->meuAssociadoId($request));
        } catch (\DomainException $e) {
            return $this->telaDeConfirmacao($pedido, $e->getMessage());
        }
        $this->recados->deixar('Reserva feita. Bom jogo!');

        return $this->redirecionar('/portal/reservas/' . $id);
    }

    /**
     * @param array<string,string> $vars
     */
    public function reserva(ServerRequestInterface $request, array $vars): string
    {
        return $this->telaDaReserva($this->minhaReserva($request, $vars), null);
    }

    /**
     * @param array<string,string> $vars
     */
    public function cancelarReserva(ServerRequestInterface $request, array $vars): string|ResponseInterface
    {
        $reserva = $this->minhaReserva($request, $vars);

        try {
            $this->cancelar->executar((int) $reserva->id(), $this->meuAssociadoId($request));
        } catch (\DomainException $e) {
            return $this->telaDaReserva($reserva, $e->getMessage());
        }
        $this->recados->deixar('Reserva cancelada. O horário ficou livre para outra pessoa.');

        return $this->redirecionar('/portal/reservas');
    }

    private function telaDeConfirmacao(HorarioPedido $pedido, ?string $erro): string
    {
        $quadra = $this->quadras->porId($pedido->quadraId) ?? throw new NaoEncontrado('Não encontramos esta quadra.');
        $fim = $pedido->inicio->modify(sprintf('+%d minutes', $quadra->duracao()));

        return $this->twig->render('@Reservas/portal_confirmar.html.twig', [
            'quadra' => $quadra,
            'pedido' => $pedido->campos(),
            'dia' => $pedido->inicio,
            'horario' => $this->agenda->horario($pedido->inicio, $fim),
            'cancela_ate' => $this->regras->atuais()->cancelaAte($pedido->inicio),
            'erro' => $erro,
        ]);
    }

    private function telaDaReserva(Reserva $reserva, ?string $erro): string
    {
        $agora = HoraDoClube::agora($this->relogio);
        $cancelaAte = $this->regras->atuais()->cancelaAte($reserva->inicio());

        return $this->twig->render('@Reservas/portal_reserva.html.twig', $this->resumo($reserva) + [
            'cancela_ate' => $cancelaAte,
            'pode_cancelar' => $reserva->estaAtiva() && $agora <= $cancelaAte && !$reserva->jaComecou($agora),
            'passou' => $reserva->jaTerminou($agora),
            'erro' => $erro,
        ]);
    }

    /**
     * @return array{reserva:Reserva, quadra:string, descricao:?string, quando:string}
     */
    private function resumo(Reserva $reserva): array
    {
        $quadra = $this->quadras->porId($reserva->quadraId());

        return [
            'reserva' => $reserva,
            'quadra' => $quadra?->nome() ?? 'Quadra excluída',
            'descricao' => $quadra?->descricao(),
            'quando' => $this->agenda->quando($reserva),
        ];
    }

    /**
     * @param array<string,string> $vars
     */
    private function minhaReserva(ServerRequestInterface $request, array $vars): Reserva
    {
        $reserva = $this->reservas->porId((int) $vars['id']);
        if ($reserva === null || !$reserva->pertenceA($this->meuAssociadoId($request))) {
            throw new NaoEncontrado('Não encontramos esta reserva na sua conta.');
        }

        return $reserva;
    }

    private function meuAssociadoId(ServerRequestInterface $request): int
    {
        /** @var array<string,mixed>|null $user */
        $user = $request->getAttribute('user');
        $associadoId = is_array($user) ? ($user['associado_id'] ?? null) : null;

        // A área 'portal' já garante o vínculo; esta checagem é defensiva.
        if (!is_int($associadoId)) {
            throw new NaoEncontrado('Sua conta não está vinculada a um associado.');
        }

        return $associadoId;
    }

    private function redirecionar(string $destino): ResponseInterface
    {
        return $this->psr17->createResponse(303)->withHeader('Location', $destino);
    }
}
