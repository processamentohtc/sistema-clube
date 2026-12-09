<?php

declare(strict_types=1);

/**
 * Conexão do banco de AUDITORIA — SEPARADO do operacional (ver doc 15).
 *
 * Isolar a trilha protege a integridade (comprometer o banco operacional não
 * apaga a auditoria), o desempenho (o volume não pesa no dia a dia) e permite
 * retenção/backup próprios. Dev/testes: SQLite em arquivo distinto. Produção:
 * aponte para outro banco/servidor via AUDIT_DB_DSN.
 */
return [
    'dsn'  => env('AUDIT_DB_DSN', 'sqlite:storage/auditoria.sqlite'),
    'user' => env('AUDIT_DB_USER'),
    'pass' => env('AUDIT_DB_PASS'),

    // Anos de guarda da trilha, definidos pelo clube (ADR 0015). O descarte roda
    // sozinho, pelas tarefas automáticas.
    'guarda_anos' => (int) env('AUDITORIA_GUARDA_ANOS', 5),

    // E-mail, de preferência fora do clube, que recebe toda semana o código que resume a trilha.
    'enviar_para' => env('AUDITORIA_ENVIAR_PARA', ''),
];
