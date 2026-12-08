<?php

declare(strict_types=1);

namespace Clube\Tests\Modules\Identidade;

use Clube\Kernel\Auth\MeioDeAutenticacao;
use Clube\Kernel\Auth\ResultadoDaVerificacao;

/**
 * O contrato também é cumprível por um meio em duas etapas.
 */
final class MeiosFicticiosTest extends ContratoDoMeioTestCase
{
    protected function criarMeio(): MeioDeAutenticacao
    {
        return new MeioCracha($this->credenciais);
    }

    protected function cadastrar(int $usuarioId): void
    {
        $this->credenciais->definir($usuarioId, 'cracha', "segredo {$usuarioId}");
    }

    protected function prova(int $usuarioId, ?ResultadoDaVerificacao $etapa): array
    {
        return $etapa === null
            ? ['numero' => (string) $usuarioId, 'resposta' => '']
            : ['numero' => '', 'resposta' => MeioCracha::assinar($etapa->paraTela['desafio'], "segredo {$usuarioId}")];
    }
}
