<?php

declare(strict_types=1);

namespace Clube\Modules\Identidade\Domain;

/**
 * Transforma a senha escolhida no que pode ser guardado.
 */
interface ProtetorDeSenha
{
    /**
     * Nome do meio de autenticação em que a senha é usada.
     */
    public function meio(): string;

    public function proteger(#[\SensitiveParameter] string $senha): string;
}
