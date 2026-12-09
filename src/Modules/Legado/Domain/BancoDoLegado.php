<?php

declare(strict_types=1);

namespace Clube\Modules\Legado\Domain;

use Clube\Modules\Mensalidades\Domain\FonteForaDoAr;

/**
 * Como se chega aos dados do sistema em Delphi. É a única peça a trocar quando a conexão real
 * existir: a tradução e as regras ficam iguais (framework-docs/ligar-o-legado.md).
 *
 * Cada linha é o que o Firebird devolve, sem tratamento. As colunas são as da view criada para a
 * integração:
 *
 * - CODIGO: a chave do associado lá
 * - CPF: com ou sem pontuação
 * - SITUACAO: D (em dia) ou A (em atraso)
 * - ABERTO_DESDE: dia do vencimento mais antigo em aberto, como 2026-11-05, ou vazio
 */
interface BancoDoLegado
{
    /**
     * @param list<string> $codigos
     * @return list<array<string,mixed>>
     * @throws FonteForaDoAr
     */
    public function porCodigos(array $codigos): array;

    /**
     * @param list<string> $cpfs só os números
     * @return list<array<string,mixed>>
     * @throws FonteForaDoAr
     */
    public function porCpfs(array $cpfs): array;
}
