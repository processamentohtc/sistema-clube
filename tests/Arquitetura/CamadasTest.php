<?php

declare(strict_types=1);

namespace Clube\Tests\Arquitetura;

use PHPUnit\Framework\TestCase;

/**
 * As regras de camadas e módulos, na forma de teste (ADR 0011). Se um destes
 * falhar, a mensagem diz o que fazer: corrija o código, não o teste.
 */
final class CamadasTest extends TestCase
{
    /** Bibliotecas e detalhes técnicos que o domínio e os casos de uso não conhecem. */
    private const array DETALHES_TECNICOS = ['PDO', 'Doctrine', 'Twig', 'Psr\\Http', 'Nyholm', 'Monolog', 'FastRoute', 'DI', 'Symfony'];

    public function testNucleoNaoConheceModulos(): void
    {
        $this->semDependencia(
            CodigoFonte::arquivos('src/Kernel', '.php'),
            ['Clube\\Modules'],
            'O núcleo não pode citar um módulo: use um evento ou um contrato do próprio núcleo.',
        );
    }

    public function testValoresCompartilhadosNaoDependemDeNada(): void
    {
        $this->semDependencia(
            CodigoFonte::arquivos('src/Shared', '.php'),
            ['Clube\\Modules', 'Clube\\Kernel', ...self::DETALHES_TECNICOS],
            'src/Shared é PHP puro: só objetos de valor usados por mais de um módulo.',
        );
    }

    public function testDominioSoConheceDominio(): void
    {
        $problemas = [];
        foreach ($this->daCamada('Domain') as $arquivo) {
            foreach (CodigoFonte::dependencias($arquivo) as $nome) {
                $permitido = !str_contains($nome, '\\') && !in_array($nome, self::DETALHES_TECNICOS, true)
                    || str_starts_with($nome, 'Clube\\Shared\\')
                    || in_array($nome, ['Clube\\Kernel\\Events\\DomainEvent', 'Clube\\Kernel\\Events\\Fato'], true)
                    || preg_match('#^Clube\\\\Modules\\\\\w+\\\\Domain(\\\\|$)#', $nome) === 1;
                if (!$permitido) {
                    $problemas[] = "{$arquivo} usa {$nome}";
                }
            }
        }

        self::assertSame([], $problemas, 'O domínio só conhece o domínio, src/Shared, DomainEvent e Fato. '
            . 'Crie uma interface no Domain e implemente-a na Infrastructure.');
    }

    public function testCasosDeUsoNaoConhecemBancoHttpNemTelas(): void
    {
        $this->semDependencia(
            $this->daCamada('Application'),
            ['Clube\\Kernel\\Http', 'Clube\\Kernel\\Database\\Connection', ...self::DETALHES_TECNICOS],
            'O caso de uso recebe dados simples e usa interfaces do Domain. Para gravar em conjunto, use Transacao.',
        );

        self::assertSame(
            [],
            CodigoFonte::queContem('#^use Clube\\\\Modules\\\\\w+\\\\(Infrastructure|Presentation)\\\\#m', $this->daCamada('Application')),
            'O caso de uso não conhece Infrastructure nem Presentation.',
        );
    }

    public function testBancoSoNaInfraestruturaENoNucleo(): void
    {
        self::assertSame(
            [],
            CodigoFonte::queContem('#->db\(\)|\bPDO\b|Doctrine#', [
                ...$this->daCamada('Domain'),
                ...$this->daCamada('Application'),
                ...$this->daCamada('Presentation'),
            ]),
            'SQL fica em um repositório da Infrastructure.',
        );
    }

    public function testModuloSoUsaODominioDeOutroModulo(): void
    {
        $problemas = [];
        foreach (CodigoFonte::arquivos('src/Modules', '.php') as $arquivo) {
            $modulo = explode('/', $arquivo)[2];
            foreach (CodigoFonte::dependencias($arquivo) as $nome) {
                if (
                    preg_match('#^Clube\\\\Modules\\\\(\w+)\\\\(\w+)#', $nome, $m) === 1
                    && $m[1] !== $modulo
                    && $m[2] !== 'Domain'
                ) {
                    $problemas[] = "{$arquivo} usa {$nome}";
                }
            }
        }

        self::assertSame([], $problemas, 'Entre módulos, use só as interfaces e os eventos do Domain do outro.');
    }

    public function testNinguemUsaOLegado(): void
    {
        $outros = array_values(array_filter(
            [...CodigoFonte::arquivos('src/Modules', '.php'), ...CodigoFonte::arquivos('src/Shared', '.php')],
            static fn (string $arquivo): bool => !str_starts_with($arquivo, 'src/Modules/Legado/'),
        ));

        $this->semDependencia($outros, ['Clube\\Modules\\Legado'], 'O formato do sistema em Delphi não sai do módulo Legado (ADR 0009). '
            . 'Crie uma porta no Domain do seu módulo e faça o Legado responder a ela.');
    }

    public function testModulosNaoDependemUmDoOutroEmCirculo(): void
    {
        $grafo = [];
        foreach (CodigoFonte::arquivos('src/Modules', '.php') as $arquivo) {
            $modulo = explode('/', $arquivo)[2];
            $grafo[$modulo] ??= [];
            foreach (CodigoFonte::dependencias($arquivo) as $nome) {
                if (preg_match('#^Clube\\\\Modules\\\\(\w+)\\\\#', $nome, $m) === 1 && $m[1] !== $modulo) {
                    $grafo[$modulo][$m[1]] = true;
                }
            }
        }

        // Retira, rodada a rodada, quem não depende de ninguém. O que sobra é círculo.
        do {
            $livres = array_keys(array_filter($grafo, static fn (array $usa): bool => $usa === []));
            foreach ($livres as $livre) {
                unset($grafo[$livre]);
            }
            foreach ($grafo as $modulo => $usa) {
                $grafo[$modulo] = array_diff_key($usa, array_flip($livres));
            }
        } while ($livres !== []);

        self::assertSame([], $grafo, 'Dependência em círculo entre módulos: quebre-a com um evento de domínio.');
    }

    /**
     * @return list<string>
     */
    private function daCamada(string $camada): array
    {
        $arquivos = array_values(array_filter(
            CodigoFonte::arquivos('src/Modules', '.php'),
            static fn (string $arquivo): bool => (explode('/', $arquivo)[3] ?? '') === $camada,
        ));
        self::assertNotSame([], $arquivos, "Nenhum arquivo encontrado na camada {$camada}.");

        return $arquivos;
    }

    /**
     * @param list<string> $arquivos
     * @param list<string> $proibidos
     */
    private function semDependencia(array $arquivos, array $proibidos, string $orientacao): void
    {
        self::assertNotSame([], $arquivos);

        $problemas = [];
        foreach ($arquivos as $arquivo) {
            foreach (CodigoFonte::dependencias($arquivo) as $nome) {
                foreach ($proibidos as $proibido) {
                    if ($nome === $proibido || str_starts_with($nome, $proibido . '\\')) {
                        $problemas[] = "{$arquivo} usa {$nome}";
                    }
                }
            }
        }

        self::assertSame([], $problemas, $orientacao);
    }
}
