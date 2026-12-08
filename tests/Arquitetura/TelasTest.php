<?php

declare(strict_types=1);

namespace Clube\Tests\Arquitetura;

use PHPUnit\Framework\TestCase;

/**
 * Regras das telas e dos arquivos de public/assets (ADRs 0010 e 0014). O que só um
 * navegador enxerga, como larguras e alvos de toque, está em tests/celular.
 */
final class TelasTest extends TestCase
{
    private const string TERCEIROS = 'public/assets/vendor/';

    public function testNenhumaTelaTemScriptEmbutido(): void
    {
        self::assertSame(
            [],
            CodigoFonte::queContem(
                '#<script\b(?![^>]*\bsrc=)|<[^>]*\son[a-z]+\s*=|javascript:#i',
                CodigoFonte::arquivos('resources/views', '.twig'),
            ),
            'Comportamento fica em public/assets/clube.js; para confirmar uma ação, use data-confirmar. '
            . 'Um nome com apóstrofo dentro de um script embutido já fez a exclusão acontecer sem perguntar.',
        );
    }

    public function testNenhumaTelaTemEstiloProprio(): void
    {
        self::assertSame(
            [],
            CodigoFonte::queContem('#\sstyle\s*=|<style\b#i', CodigoFonte::arquivos('resources/views', '.twig')),
            'A aparência vem do design system (framework-docs/design-system.md). Falta uma classe? Crie-a em clube.css.',
        );
    }

    public function testCamposSoNascemNosComponentes(): void
    {
        $telas = array_filter(
            CodigoFonte::arquivos('resources/views', '.twig'),
            static fn (string $tela): bool => !str_starts_with($tela, 'resources/views/componentes/'),
        );

        self::assertSame(
            [],
            CodigoFonte::queContem('#<(select|textarea)\b|<input\b(?![^>]*type="hidden")#i', array_values($telas)),
            'Use f.campo, f.selecao, f.texto_longo, f.marcar ou f.campo_repetido: assim todos ficam iguais e acessíveis.',
        );
        self::assertSame(
            [],
            CodigoFonte::queContem('#<button\b(?![^>]*class="btn btn-)#i', array_values($telas)),
            'Todo botão usa btn btn-primary, btn-outline-primary ou btn-outline-danger.',
        );
    }

    public function testCoresECantosSaemSoDoBlocoDeValores(): void
    {
        [$valores, $regras] = explode('FIM DOS VALORES */', CodigoFonte::ler('public/assets/clube.css'));

        preg_match_all('/#[0-9a-f]{3,8}\b|\b(?:rgb|hsl)a?\([^)]*\)|border-radius:(?! var\(--clube-raio)[^;]*;/i', $regras, $soltos);
        self::assertSame([], $soltos[0], 'Declare o valor no bloco VALORES de clube.css e use var(--clube-...).');

        preg_match_all('/--clube-raio[a-z-]*:/', $valores, $cantos);
        self::assertSame(['--clube-raio:', '--clube-raio-cartao:'], $cantos[0], 'O sistema tem só dois cantos.');
    }

    public function testArquivosDeTerceirosSaoOsOriginais(): void
    {
        $previstos = [];
        foreach ($this->versoes() as $biblioteca) {
            foreach ($biblioteca['arquivos'] as $arquivo => $hash) {
                $previstos[self::TERCEIROS . $arquivo] = $hash;
            }
        }
        ksort($previstos);

        $presentes = [];
        foreach (CodigoFonte::arquivos('public/assets/vendor', '') as $arquivo) {
            if ($arquivo !== self::TERCEIROS . 'versoes.json') {
                $presentes[$arquivo] = 'sha384-' . base64_encode(hash('sha384', CodigoFonte::ler($arquivo), true));
            }
        }

        self::assertSame(
            $previstos,
            $presentes,
            'Nunca edite um arquivo de terceiros. Ao trocar de versão, registre-a em vendor/versoes.json.',
        );
    }

    public function testTodoIconeUsadoExiste(): void
    {
        $existentes = array_keys($this->versoes()['bootstrap-icons']['icones'] ?? []);
        $usados = [];
        foreach (
            [
                ...CodigoFonte::arquivos('resources/views', '.twig'),
                ...CodigoFonte::arquivos('src/Modules', 'Module.php'),
                'public/assets/clube.js',
            ] as $arquivo
        ) {
            preg_match_all(
                "#\\bicone\\('([a-z-]+)'|new ItemDeMenu\\('[^']*', '[^']*', '([a-z-]+)'#",
                CodigoFonte::ler($arquivo),
                $achados,
            );
            $usados = [...$usados, ...array_filter([...$achados[1], ...$achados[2]])];
        }

        self::assertGreaterThan(5, count($usados));
        self::assertSame([], array_values(array_diff(array_unique($usados), $existentes)), 'Ícone que não está em icones.svg.');
    }

    /**
     * @return array<string,array{arquivos:array<string,string>, icones?:array<string,string>}>
     */
    private function versoes(): array
    {
        return json_decode(CodigoFonte::ler(self::TERCEIROS . 'versoes.json'), true, flags: JSON_THROW_ON_ERROR);
    }
}
