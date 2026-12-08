<?php

declare(strict_types=1);

namespace Clube\Tests;

use Clube\Kernel\Config\Config;
use Clube\Kernel\Database\Connection;
use Clube\Kernel\Database\Migrator;
use Clube\Kernel\Module\Catalogo;

/**
 * Bancos descartáveis para os testes. Sem configuração, usa SQLite em memória. Para
 * rodar a MESMA bateria em um servidor (ADR 0007), aponte para ele:
 *
 *     TEST_DB_DSN="pgsql:host=127.0.0.1;port=5432"     TEST_DB_USER=... TEST_DB_PASS=...
 *     TEST_DB_DSN="mariadb:host=127.0.0.1;port=3306"   TEST_DB_USER=... TEST_DB_PASS=...
 *
 * O usuário precisa poder criar bancos. Só bancos "clube_teste_*", criados aqui,
 * são usados e apagados.
 */
final class BancoDeTeste
{
    /** Bancos recentes mantidos; os mais antigos são apagados para não acumular conexões. */
    private const int MANTER = 4;

    /** @var list<string> */
    private static array $criados = [];

    private static bool $limpezaAgendada = false;

    /**
     * Configuração ('dsn', 'user', 'pass') de um banco novo e sem tabelas.
     *
     * @return array{dsn:string, user:string, pass:string}
     */
    public static function vazio(): array
    {
        $servidor = self::servidor();
        if ($servidor === null) {
            return ['dsn' => 'sqlite::memory:', 'user' => '', 'pass' => ''];
        }

        self::agendarLimpeza();
        while (count(self::$criados) >= self::MANTER) {
            self::apagar((string) array_shift(self::$criados));
        }

        $nome = 'clube_teste_' . bin2hex(random_bytes(6));
        self::administrar('CREATE DATABASE ' . $nome);
        self::$criados[] = $nome;

        return self::apontar($nome);
    }

    /**
     * Conexão com um banco novo, já com as tabelas do sistema.
     */
    public static function conexao(): Connection
    {
        $conexao = new Connection(new Config(['database' => self::vazio()], self::raiz()));
        self::migrar($conexao);

        return $conexao;
    }

    public static function migrar(Connection $conexao): void
    {
        (new Migrator($conexao, (new Catalogo(new Config([], self::raiz())))->migrations()))->run();
    }

    private static function raiz(): string
    {
        return dirname(__DIR__);
    }

    private static function servidor(): ?string
    {
        $dsn = getenv('TEST_DB_DSN');

        return $dsn === false || $dsn === '' ? null : rtrim($dsn, ';');
    }

    /**
     * @return array{dsn:string, user:string, pass:string}
     */
    private static function apontar(string $banco): array
    {
        return [
            'dsn' => self::servidor() . ';dbname=' . $banco,
            'user' => (string) getenv('TEST_DB_USER'),
            'pass' => (string) getenv('TEST_DB_PASS'),
        ];
    }

    private static function ehPostgres(): bool
    {
        return str_starts_with((string) self::servidor(), 'pgsql:');
    }

    private static function administrar(string $sql): void
    {
        $conexao = new Connection(new Config(
            ['database' => self::apontar(self::ehPostgres() ? 'postgres' : 'information_schema')],
            self::raiz(),
        ));
        $conexao->db()->executeStatement($sql);
        $conexao->db()->close();
    }

    private static function apagar(string $nome): void
    {
        self::administrar('DROP DATABASE IF EXISTS ' . $nome . (self::ehPostgres() ? ' WITH (FORCE)' : ''));
    }

    private static function agendarLimpeza(): void
    {
        if (!self::$limpezaAgendada) {
            self::$limpezaAgendada = true;
            register_shutdown_function(static function (): void {
                array_map(self::apagar(...), self::$criados);
            });
        }
    }
}
