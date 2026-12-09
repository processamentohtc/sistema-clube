<?php

declare(strict_types=1);

namespace Clube\Kernel\Ambiente;

/**
 * Uma coisa conferida no ambiente, e o que fazer se não estiver boa.
 */
final readonly class Verificacao
{
    public const string CERTO = 'certo';
    public const string ATENCAO = 'atencao';
    public const string ERRO = 'erro';

    private function __construct(
        public string $nivel,
        public string $texto,
    ) {
    }

    public static function certo(string $texto): self
    {
        return new self(self::CERTO, $texto);
    }

    /**
     * Funciona, mas falta algo que convém.
     */
    public static function atencao(string $texto): self
    {
        return new self(self::ATENCAO, $texto);
    }

    /**
     * Não publique assim.
     */
    public static function erro(string $texto): self
    {
        return new self(self::ERRO, $texto);
    }
}
