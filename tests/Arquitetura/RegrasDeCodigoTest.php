<?php

declare(strict_types=1);

namespace Clube\Tests\Arquitetura;

use PHPUnit\Framework\TestCase;

/**
 * Regras que valem arquivo a arquivo (ADRs 0006, 0007, 0010 e 0011).
 *
 * As listas "PENDENTES" são catracas: só podem diminuir. Ao corrigir um arquivo,
 * retire-o da lista. Nunca acrescente um.
 */
final class RegrasDeCodigoTest extends TestCase
{
    /** Leem a requisição direto; a fase E2 cria o leitor único e zera a lista. */
    private const array ENTRADA_DIRETA_PENDENTES = [
        'src/Modules/Associados/Presentation/AssociadoController.php',
        'src/Modules/Auditoria/Presentation/AuditoriaController.php',
        'src/Modules/Eventos/Presentation/EventoController.php',
        'src/Modules/Identidade/Presentation/LoginController.php',
        'src/Modules/Inscricoes/Presentation/ConviteController.php',
        'src/Modules/Pagamentos/Presentation/PagamentoSimuladoController.php',
    ];

    /** Usam recursos exclusivos do SQLite; a fase E3 zera a lista. */
    private const array SO_SQLITE_PENDENTES = [
        'database/migrations/0001_auth_rbac.sql',
        'database/migrations/0002_associados.sql',
        'database/migrations/0005_api_tokens.sql',
        'database/migrations/0007_eventos.sql',
        'database/migrations/0008_inscricoes.sql',
        'database/migrations/0010_pagamentos.sql',
        'src/Kernel/Audit/AuditStore.php',
        'src/Kernel/Auth/TokenAuth.php',
        'src/Kernel/Database/Connection.php',
        'src/Kernel/Database/Seeder.php',
        'src/Modules/Associados/Infrastructure/PdoAssociadoRepository.php',
        'src/Modules/Eventos/Infrastructure/PdoEventoRepository.php',
        'src/Modules/Inscricoes/Infrastructure/PdoInscricaoRepository.php',
        'src/Modules/Pagamentos/Infrastructure/PdoPagamentoRepository.php',
    ];

    public function testNinguemNovoLeARequisicaoDireto(): void
    {
        self::assertSame(
            self::ENTRADA_DIRETA_PENDENTES,
            CodigoFonte::queContem(
                '#getParsedBody|getQueryParams|getUploadedFiles|\$_(GET|POST|COOKIE|REQUEST|FILES|SERVER|SESSION|ENV)\b#',
                CodigoFonte::arquivos('src/Modules', '.php'),
            ),
            'Toda entrada é hostil (ADR 0006). A lista de pendentes só pode diminuir.',
        );
    }

    public function testNenhumRecursoNovoExclusivoDoSqlite(): void
    {
        self::assertSame(
            self::SO_SQLITE_PENDENTES,
            CodigoFonte::queContem(
                "#datetime\('now'\)|strftime\(|randomblob|\bINSERT OR\b|\bAUTOINCREMENT\b|\bPRAGMA\b#i",
                [...CodigoFonte::arquivos('database/migrations', '.sql'), ...CodigoFonte::arquivos('src', '.php')],
            ),
            'O banco pode mudar (ADR 0007): use SQL padrão e horário vindo da aplicação. '
            . 'A lista de pendentes só pode diminuir.',
        );
    }

    public function testTelasNaoDesligamOEscape(): void
    {
        self::assertSame(
            [],
            CodigoFonte::queContem('#\|\s*raw\b|autoescape#', CodigoFonte::arquivos('resources/views', '.twig')),
            'Nada de |raw nem autoescape nas telas (ADR 0006).',
        );
    }

    public function testTelasNaoCarregamNadaDeTerceiros(): void
    {
        self::assertSame(
            [],
            CodigoFonte::queContem(
                '#<(script|link|img|iframe)\b[^>]*(src|href)\s*=\s*["\'](https?:)?//#i',
                CodigoFonte::arquivos('resources/views', '.twig'),
            ),
            'CSS, JavaScript, fontes e imagens são servidos pelo próprio sistema (ADR 0010).',
        );
    }

    public function testNenhumCaminhoDeUmaMaquinaEspecifica(): void
    {
        $arquivos = [
            ...CodigoFonte::arquivos('src', '.php'),
            ...CodigoFonte::arquivos('config', '.php'),
            ...CodigoFonte::arquivos('public', '.php'),
            ...CodigoFonte::arquivos('resources', '.twig'),
            'README.md',
            'CLAUDE.md',
            'composer.json',
            '.env.example',
        ];

        self::assertSame(
            [],
            CodigoFonte::queContem('#(?<![A-Za-z])[A-Z]:[\\\\/](?![\\\\/])|/home/\w|/Users/\w#', $arquivos),
            'Nada pode depender de uma máquina (ADR 0011): use caminho relativo ou variável de ambiente.',
        );
    }

    public function testTodoArquivoPhpUsaTiposEstritos(): void
    {
        $sem = [];
        foreach (['src', 'config', 'public', 'tests'] as $pasta) {
            foreach (CodigoFonte::arquivos($pasta, '.php') as $arquivo) {
                if (!str_contains(CodigoFonte::semComentarios($arquivo), 'declare(strict_types=1);')) {
                    $sem[] = $arquivo;
                }
            }
        }

        self::assertSame([], $sem, 'Comece o arquivo com declare(strict_types=1).');
    }
}
