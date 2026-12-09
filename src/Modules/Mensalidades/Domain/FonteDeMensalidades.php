<?php

declare(strict_types=1);

namespace Clube\Modules\Mensalidades\Domain;

use Clube\Shared\Cpf;

/**
 * Porta para quem controla as mensalidades. Só pergunta: nada é alterado lá (ADR 0009).
 */
interface FonteDeMensalidades
{
    /**
     * Há uma fonte configurada? Sem ela, o módulo não aparece em lugar nenhum.
     */
    public function ligada(): bool;

    /**
     * @param array<int,Cpf> $cpfs id do associado => CPF
     * @throws FonteForaDoAr
     */
    public function consultar(array $cpfs): RespostaDaFonte;
}
