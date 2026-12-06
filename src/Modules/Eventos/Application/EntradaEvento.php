<?php

declare(strict_types=1);

namespace Clube\Modules\Eventos\Application;

use Clube\Modules\Eventos\Domain\SituacaoEvento;

/**
 * Conversões de entrada compartilhadas por Cadastrar/Editar, com mensagens de
 * erro em linguagem humana (doc 14 §3 — nada de jargão).
 */
final class EntradaEvento
{
    public static function dataObrigatoria(string $valor): \DateTimeImmutable
    {
        $valor = trim($valor);
        if ($valor === '') {
            throw new \InvalidArgumentException('Informe a data e a hora de início do evento.');
        }

        return self::interpretarData($valor);
    }

    public static function dataOpcional(?string $valor): ?\DateTimeImmutable
    {
        $valor = trim((string) $valor);
        if ($valor === '') {
            return null;
        }

        return self::interpretarData($valor);
    }

    public static function situacao(string $valor): SituacaoEvento
    {
        $situacao = SituacaoEvento::tryFrom($valor);
        if ($situacao === null) {
            throw new \InvalidArgumentException('Situação de evento inválida.');
        }

        return $situacao;
    }

    private static function interpretarData(string $valor): \DateTimeImmutable
    {
        // Aceita tanto "Y-m-d H:i" quanto o formato do campo datetime-local ("Y-m-dTH:i").
        $normalizado = str_replace('T', ' ', $valor);
        try {
            return new \DateTimeImmutable($normalizado);
        } catch (\Exception) {
            throw new \InvalidArgumentException('Informe uma data e hora válidas.');
        }
    }
}
