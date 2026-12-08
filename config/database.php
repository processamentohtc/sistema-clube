<?php

declare(strict_types=1);

/**
 * Conexão do banco operacional.
 *
 * Dev/testes: SQLite (zero setup). Produção: PostgreSQL ou MariaDB — basta trocar
 * o DB_DSN no .env (ex.: "pgsql:host=...;dbname=clube" ou "mariadb:host=...;dbname=clube").
 * A auditoria usa conexão SEPARADA, no arquivo config/auditoria.php (doc 15).
 */
return [
    'dsn'  => env('DB_DSN', 'sqlite:storage/database.sqlite'),
    'user' => env('DB_USER'),
    'pass' => env('DB_PASS'),
];
