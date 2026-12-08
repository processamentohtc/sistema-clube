<?php

declare(strict_types=1);

namespace Clube\Kernel\Rbac;

use Clube\Kernel\Database\Connection;
use Clube\Kernel\Module\Catalogo;

/**
 * Leva ao banco as permissões que os módulos instalados declaram. Nunca tira nem devolve
 * permissões de um papel: depois de criada, a concessão é decisão do clube.
 */
final class PermissoesDosModulos
{
    public function __construct(
        private readonly Connection $connection,
        private readonly Catalogo $catalogo,
    ) {
    }

    /**
     * @return list<string> nomes das permissões criadas agora
     */
    public function sincronizar(): array
    {
        $db = $this->connection->db();

        $papeis = [];
        foreach (Papel::cases() as $papel) {
            $id = $db->fetchOne('SELECT id FROM papeis WHERE nome = ?', [$papel->value]);
            if ($id === false) {
                $db->insert('papeis', ['nome' => $papel->value, 'descricao' => $papel->descricao()]);
                $id = $db->lastInsertId();
            }
            $papeis[$papel->value] = (int) $id;
        }

        $criadas = [];
        foreach ($this->catalogo->instalados() as $modulo) {
            foreach ($modulo->permissoes() as $permissao) {
                if ($db->fetchOne('SELECT id FROM permissoes WHERE nome = ?', [$permissao->nome]) !== false) {
                    $db->update('permissoes', ['descricao' => $permissao->descricao], ['nome' => $permissao->nome]);
                    continue;
                }
                $db->insert('permissoes', ['nome' => $permissao->nome, 'descricao' => $permissao->descricao]);
                $id = (int) $db->lastInsertId();
                foreach ($permissao->papeis as $papel) {
                    $db->insert('permissao_papel', ['permissao_id' => $id, 'papel_id' => $papeis[$papel->value]]);
                }
                $criadas[] = $permissao->nome;
            }
        }

        return $criadas;
    }
}
