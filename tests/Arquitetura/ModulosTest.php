<?php

declare(strict_types=1);

namespace Clube\Tests\Arquitetura;

use Clube\Kernel\Config\Config;
use Clube\Kernel\Console\GeradorDeModulo;
use Clube\Kernel\Http\RouteCollector;
use Clube\Kernel\Module\Catalogo;

/**
 * Um módulo é completo em si mesmo (ADR 0018).
 */
final class ModulosTest extends SistemaCompletoTestCase
{
    private const array PASTAS = ['Application', 'Domain', 'Infrastructure', 'Presentation', 'migrations', 'telas'];

    public function testCadaPastaSegueAMesmaEstrutura(): void
    {
        $problemas = [];
        foreach (glob(CodigoFonte::raiz() . '/src/Modules/*/*') ?: [] as $caminho) {
            $modulo = basename(dirname($caminho));
            if (!in_array(basename($caminho), [...self::PASTAS, $modulo . 'Module.php'], true)) {
                $problemas[] = $modulo . '/' . basename($caminho);
            }
        }

        self::assertSame([], $problemas, 'Um módulo tem só ' . implode(', ', self::PASTAS) . ' e a classe <Nome>Module.');
    }

    public function testNadaForaDosModulosCitaUmModulo(): void
    {
        self::assertSame(
            [
                'config/autenticacao.php', // escolhe os meios de entrar
                'config/modulos.php', // diz quais estão ligados
            ],
            CodigoFonte::queContem('#Clube\\\\Modules\\\\#', [
                ...CodigoFonte::arquivos('config', '.php'),
                ...CodigoFonte::arquivos('public', '.php'),
                'bin/console',
            ]),
            'Ligações, permissões, rotas e telas ficam na classe do módulo (Modulo).',
        );
    }

    public function testPermissoesLevamONomeDoModulo(): void
    {
        $problemas = [];
        $vistas = [];
        foreach ($this->catalogo()->instalados() as $modulo) {
            foreach ($modulo->permissoes() as $permissao) {
                if (!str_starts_with($permissao->nome, GeradorDeModulo::separar($modulo->nome(), '_') . '.') || isset($vistas[$permissao->nome])) {
                    $problemas[] = "{$modulo->nome()}: {$permissao->nome}";
                }
                $vistas[$permissao->nome] = true;
            }
        }

        self::assertSame([], $problemas, 'Use "modulo.acao", sem repetir: setores.editar.');
        self::assertGreaterThan(10, count($vistas));
    }

    public function testTodaRotaDizComoApareceNaAuditoria(): void
    {
        $problemas = [];
        foreach ($this->subir(self::modulos())->get(RouteCollector::class)->all() as $rota) {
            [$operacao, $frase] = $rota['opts']['auditoria'] ?? ['', ''];
            if ($rota['modulo'] === null || $operacao === '' || preg_match('/^\p{Lu}.+\.$/u', $frase) !== 1) {
                $problemas[] = $rota['method'] . ' ' . $rota['path'];
            }
        }

        self::assertSame([], $problemas, "Declare na rota: 'auditoria' => ['Consulta', 'Consultou a lista de setores.'].");
    }

    /**
     * Quem investiga precisa saber de quem era a ficha aberta, e não só que alguém abriu uma.
     */
    public function testRotaDeUmRegistroDizDeQueTipoEleE(): void
    {
        $problemas = [];
        foreach ($this->subir(self::modulos())->get(RouteCollector::class)->all() as $rota) {
            $auditoria = $rota['opts']['auditoria'];
            if (str_contains($rota['path'], '{id') && ($auditoria[2] ?? '') === '') {
                $problemas[] = $rota['method'] . ' ' . $rota['path'];
            }
        }

        self::assertSame([], $problemas, "Diga o tipo do registro: 'auditoria' => ['Consulta de dados pessoais', 'Consultou a ficha de um associado.', 'Associado'].");
    }

    public function testMigrationsDosModulosTemDataEHora(): void
    {
        $fora = [];
        foreach ($this->catalogo()->migrations() as $pasta) {
            foreach (glob($pasta . '/*.php') ?: [] as $arquivo) {
                if (!str_ends_with($pasta, '/database/migrations') && preg_match('/^20\d\d(_\d\d){2}_\d{6}_[a-z0-9_]+\.php$/D', basename($arquivo)) !== 1) {
                    $fora[] = basename($arquivo);
                }
            }
        }

        self::assertSame([], $fora, 'Nome de migration: 2026_12_08_170000_assunto.php. Assim a ordem é a de criação.');
        self::assertCount(
            4,
            CodigoFonte::arquivos('database/migrations', '.php'),
            'database/migrations guarda só a base antiga. Migration nova vai na pasta do módulo (ou, se for do núcleo, em src/Kernel/Database/migrations).',
        );
    }

    private function catalogo(): Catalogo
    {
        return new Catalogo(new Config([], CodigoFonte::raiz()));
    }
}
