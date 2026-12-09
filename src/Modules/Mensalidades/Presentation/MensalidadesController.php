<?php

declare(strict_types=1);

namespace Clube\Modules\Mensalidades\Presentation;

use Clube\Kernel\Auth\Recados;
use Clube\Kernel\Http\NaoEncontrado;
use Clube\Modules\Mensalidades\Application\ConferirMensalidades;
use Clube\Modules\Mensalidades\Domain\FonteForaDoAr;
use Nyholm\Psr7\Factory\Psr17Factory;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Twig\Environment;

final class MensalidadesController
{
    public function __construct(
        private readonly Environment $twig,
        private readonly ConsultaMensalidades $consulta,
        private readonly ConferirMensalidades $conferir,
        private readonly Recados $recados,
        private readonly Psr17Factory $psr17,
    ) {
    }

    /**
     * Portal: sempre o associado de quem entrou, nunca um id do endereço.
     */
    public function minhas(ServerRequestInterface $request): string
    {
        /** @var array<string,mixed>|null $user */
        $user = $request->getAttribute('user');
        $associadoId = is_array($user) ? ($user['associado_id'] ?? null) : null;
        if (!is_int($associadoId)) {
            throw new NaoEncontrado('Sua conta não está vinculada a um associado.');
        }

        return $this->twig->render('@Mensalidades/portal.html.twig', [
            'm' => $this->consulta->de($associadoId),
            'consulta' => $this->consulta,
        ]);
    }

    /**
     * A equipe quer a resposta agora: a pessoa está no balcão dizendo que já pagou.
     *
     * @param array<string,string> $vars
     */
    public function conferirAgora(ServerRequestInterface $request, array $vars): ResponseInterface
    {
        try {
            $problemas = $this->conferir->de((int) $vars['id']);
            $problemas === []
                ? $this->recados->deixar('Mensalidades conferidas agora.')
                : $this->recados->deixar('O sistema de mensalidades respondeu, mas não deu para usar a resposta. ' . implode(' ', $problemas), 'atencao');
        } catch (FonteForaDoAr) {
            $this->recados->deixar('O sistema de mensalidades não respondeu. Continua valendo a última situação conhecida.', 'atencao');
        } catch (\DomainException) {
            throw new NaoEncontrado('Não encontramos este associado. Ele pode ter sido excluído.');
        }

        return $this->psr17->createResponse(303)->withHeader('Location', '/associados/' . $vars['id']);
    }
}
