<?php

declare(strict_types=1);

if (!function_exists('env')) {
    /**
     * Lê uma variável de ambiente, convertendo valores textuais conhecidos.
     */
    function env(string $key, mixed $default = null): mixed
    {
        // O ambiente real vem primeiro; $_ENV é onde o arquivo .env é carregado.
        $value = getenv($key);
        if ($value === false) {
            $value = $_ENV[$key] ?? $_SERVER[$key] ?? null;
        }

        if ($value === null) {
            return $default;
        }

        return match (strtolower((string) $value)) {
            'true', '(true)'   => true,
            'false', '(false)' => false,
            'null', '(null)'   => null,
            'empty', '(empty)' => '',
            default            => $value,
        };
    }
}
