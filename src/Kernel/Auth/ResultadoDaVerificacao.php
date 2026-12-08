<?php

declare(strict_types=1);

namespace Clube\Kernel\Auth;

/**
 * Resposta de um meio de autenticação: identificou, recusou ou precisa de mais uma
 * etapa (ex.: enviar um desafio ao aparelho e receber a resposta dele).
 */
final readonly class ResultadoDaVerificacao
{
    /**
     * @param int|null $usuarioId identificado; ou, na recusa, a conta visada (só para a auditoria)
     * @param array<string,string> $paraTela
     * @param array<string,string> $estado
     */
    private function __construct(
        public bool $identificada,
        public bool $continua,
        public ?int $usuarioId = null,
        public array $paraTela = [],
        public array $estado = [],
    ) {
    }

    public static function identificada(int $usuarioId): self
    {
        return new self(true, false, $usuarioId);
    }

    public static function recusada(?int $contaVisada = null): self
    {
        return new self(false, false, $contaVisada);
    }

    /**
     * Falta uma etapa deste mesmo meio.
     *
     * @param array<string,string> $paraTela dados que a tela precisa; a pessoa pode vê-los
     * @param array<string,string> $estado dados guardados no servidor até a próxima etapa
     */
    public static function continuar(array $paraTela = [], array $estado = []): self
    {
        return new self(false, true, null, $paraTela, $estado);
    }
}
