<?php

declare(strict_types=1);

namespace Clube\Modules\Inscricoes\Application;

use Clube\Modules\Eventos\Domain\EventoRepository;

/**
 * Caso de uso (gestão): gera (ou regenera) o token do link público de convite
 * de um evento. O token é de alta entropia e difícil de adivinhar (doc 10 §2.4).
 * Regenerar invalida o link anterior.
 */
final class GerarTokenConvite
{
    public function __construct(private readonly EventoRepository $eventos)
    {
    }

    public function executar(int $eventoId): string
    {
        $evento = $this->eventos->porId($eventoId);
        if ($evento === null) {
            throw new \DomainException('Evento não encontrado.');
        }

        $token = 'cvt_' . bin2hex(random_bytes(16));
        $this->eventos->definirTokenConvite($eventoId, $token);

        return $token;
    }
}
