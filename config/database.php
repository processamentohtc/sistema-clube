<?php

declare(strict_types=1);

/**
 * Conexão do banco operacional.
 *
 * Dev/testes: SQLite (zero setup). Produção: PostgreSQL/MySQL — basta trocar
 * o DB_DSN no .env (ex.: "pgsql:host=...;dbname=clube").
 * A auditoria usa conexão SEPARADA (ver doc 15); entrará quando for a banco.
 */
return [
    'dsn'  => env('DB_DSN', 'sqlite:storage/database.sqlite'),
    'user' => env('DB_USER'),
    'pass' => env('DB_PASS'),
];
