<?php

declare(strict_types=1);

namespace Clube\Modules\Identidade\Infrastructure;

use Clube\Kernel\Ambiente\Verificacao;
use Clube\Kernel\Database\Connection;

final class VerificacaoDeContas
{
    public function __construct(private readonly Connection $connection)
    {
    }

    /**
     * @return list<Verificacao>
     */
    public function todas(): array
    {
        $db = $this->connection->db();

        return [
            (int) $db->fetchOne("SELECT COUNT(*) FROM usuarios WHERE ativo = TRUE AND email LIKE '%@clube.test'") > 0
                ? Verificacao::erro('Há contas de demonstração, com senhas que qualquer um conhece. Comece com um banco vazio.')
                : Verificacao::certo('Não há contas de demonstração.'),
            (int) $db->fetchOne('SELECT COUNT(*) FROM usuarios WHERE ativo = TRUE AND is_admin = TRUE') > 0
                ? Verificacao::certo('Há um administrador.')
                : Verificacao::erro('Não há administrador. Crie com: php bin/console conta:administrador'),
        ];
    }
}
