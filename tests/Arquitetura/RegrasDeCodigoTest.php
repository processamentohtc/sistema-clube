<?php

declare(strict_types=1);

namespace Clube\Tests\Arquitetura;

use PHPUnit\Framework\TestCase;

/**
 * Regras que valem arquivo a arquivo (ADRs 0006, 0007, 0010 e 0011).
 */
final class RegrasDeCodigoTest extends TestCase
{
    /** Únicos que podem tocar a requisição crua ou as variáveis globais do PHP. */
    private const array PODEM_LER_A_REQUISICAO = [
        'src/Kernel/Auth/SessionAuth.php',
        'src/Kernel/Entrada/Entrada.php',
        'src/Kernel/Http/IpDoCliente.php',
        'src/Kernel/Support/helpers.php',
    ];

    public function testSoALeituraUnicaTocaARequisicao(): void
    {
        self::assertSame(
            self::PODEM_LER_A_REQUISICAO,
            CodigoFonte::queContem(
                '#getParsedBody|getQueryParams|getUploadedFiles|getCookieParams|getServerParams|filter_input'
                . '|php://input|\$_(GET|POST|COOKIE|REQUEST|FILES|SERVER|SESSION|ENV)\b#',
                CodigoFonte::arquivos('src', '.php'),
            ),
            'Toda entrada é hostil (ADR 0006): leia com Entrada::doFormulario() ou Entrada::doEndereco().',
        );
    }

    public function testSqlServeAQualquerBancoSuportado(): void
    {
        self::assertSame(
            ['src/Kernel/Database/Connection.php'], // único lugar que conhece as diferenças
            CodigoFonte::queContem(
                '#\b(datetime|strftime|randomblob|NOW|IFNULL|GROUP_CONCAT|string_agg)\(|CURRENT_TIMESTAMP'
                . '|\bINSERT (OR|IGNORE)\b|\bON (CONFLICT|DUPLICATE KEY)\b|\bREPLACE INTO\b|\bRETURNING\b'
                . '|\b(AUTOINCREMENT|AUTO_INCREMENT|SERIAL|PRAGMA|ILIKE)\b#',
                [...CodigoFonte::arquivos('database/migrations', '.php'), ...CodigoFonte::arquivos('src', '.php')],
            ),
            'O banco pode ser SQLite, PostgreSQL ou MariaDB (ADR 0007): use SQL padrão, TRUE/FALSE, '
            . 'horário vindo da aplicação (Carimbo) e Tabela nas migrations.',
        );
    }

    public function testRecusaSaiSempreDaPaginaDeErro(): void
    {
        self::assertSame(
            [
                'src/Kernel/Http/Middleware/ErrorHandler.php', // detalhes do erro, só com APP_DEBUG
                'src/Modules/Identidade/Presentation/AcessoController.php', // 429 na própria tela de entrar
                'src/Modules/Inscricoes/Presentation/ConviteController.php', // 429 no formulário; convite inválido
                'src/Modules/Pagamentos/Presentation/PagamentoController.php', // 409 com a volta à inscrição
            ],
            CodigoFonte::queContem('#createResponse\((4|5)\d\d\)#', CodigoFonte::arquivos('src', '.php')),
            'Em um controller, lance NaoEncontrado; em um middleware, use PaginaDeErro. A tela sai pronta.',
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
