<?php

declare(strict_types=1);

namespace Clube\Kernel\Rbac;

/**
 * Motor central de autorização (RBAC).
 *
 * ESQUELETO: por ora nega tudo (coerente com "negar por padrão"). No MVP,
 * resolverá papéis e permissões do usuário (semeados em banco) e permitirá
 * que cada módulo DECLARE suas permissões aqui, com namespace próprio
 * (ex.: 'associados.ver'). Ver especificação, doc 08 §6.
 */
final class AccessControl
{
    public function allows(mixed $user, string $permission): bool
    {
        return false;
    }
}
