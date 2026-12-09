<?php

declare(strict_types=1);

namespace Clube\Modules\Reservas\Presentation;

use Clube\Kernel\Entrada\Entrada;
use Clube\Kernel\Entrada\EntradaInvalida;
use Clube\Kernel\Entrada\Leitor;
use Clube\Kernel\Http\NaoEncontrado;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Quadra e início de um horário, vindos do endereço ou do formulário: ?quadra=1&inicio=2026-12-10T08:00.
 */
final readonly class HorarioPedido
{
    private function __construct(
        public int $quadraId,
        public \DateTimeImmutable $inicio,
    ) {
    }

    public static function de(Entrada $entrada): self
    {
        try {
            return $entrada->ler(static function (Leitor $l): self {
                $quadra = $l->inteiroOpcional('quadra', 'Quadra', 1, PHP_INT_MAX);
                $texto = $l->textoOpcional('inicio', 'Horário', 16) ?? '';
                $inicio = \DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $texto);
                if ($quadra === null || $inicio === false || $inicio->format('Y-m-d\TH:i') !== $texto) {
                    throw new NaoEncontrado('Não encontramos este horário. Escolha outro, por favor.');
                }

                return new self($quadra, $inicio);
            });
        } catch (EntradaInvalida) {
            throw new NaoEncontrado('Não encontramos este horário. Escolha outro, por favor.');
        }
    }

    public static function doEndereco(ServerRequestInterface $request): self
    {
        return self::de(Entrada::doEndereco($request));
    }

    /**
     * @return array{quadra:int, inicio:string}
     */
    public function campos(): array
    {
        return ['quadra' => $this->quadraId, 'inicio' => $this->inicio->format('Y-m-d\TH:i')];
    }
}
