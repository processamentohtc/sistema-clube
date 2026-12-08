<?php

declare(strict_types=1);

namespace Clube\Modules\Identidade\Application;

use Clube\Kernel\Auth\MeioDeAutenticacao;

/**
 * O que falta para a entrada em andamento terminar.
 */
final readonly class EtapaDoAcesso
{
    /**
     * @param array<string,MeioDeAutenticacao> $meios opções oferecidas à pessoa
     * @param array<string,string> $paraTela dados que o meio mandou para a tela
     * @param bool $emAndamento já passou da primeira etapa
     */
    public function __construct(
        public array $meios,
        public bool $identificado,
        public array $paraTela = [],
        public bool $emAndamento = false,
    ) {
    }
}
