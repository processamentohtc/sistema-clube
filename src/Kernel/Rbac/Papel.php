<?php

declare(strict_types=1);

namespace Clube\Kernel\Rbac;

/**
 * Papéis que existem em qualquer instalação. Outros podem ser criados no banco.
 */
enum Papel: string
{
    case Administrador = 'Administrador';
    case Secretaria = 'Secretaria';
    case Integracao = 'Integração';

    public function descricao(): string
    {
        return match ($this) {
            self::Administrador => 'Acesso total ao sistema',
            self::Secretaria => 'Atendimento e cadastro de associados',
            self::Integracao => 'Conta de serviço para a API (somente leitura)',
        };
    }
}
