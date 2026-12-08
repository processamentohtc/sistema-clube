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

    /**
     * Telas ainda com estilo embutido e quantos. Só pode diminuir: ao converter uma tela,
     * baixe o número ou apague a linha. A lista acaba na E5.5.
     */
    private const array ESTILOS_A_CONVERTER = [
        'resources/views/associados/ficha.html.twig' => 9,
        'resources/views/associados/form.html.twig' => 14,
        'resources/views/auditoria/lista.html.twig' => 19,
        'resources/views/convite/comprovante.html.twig' => 18,
        'resources/views/convite/formulario.html.twig' => 10,
        'resources/views/convite/indisponivel.html.twig' => 2,
        'resources/views/eventos/ficha.html.twig' => 29,
        'resources/views/eventos/form.html.twig' => 11,
        'resources/views/eventos/lista.html.twig' => 14,
        'resources/views/eventos/publico_detalhe.html.twig' => 12,
        'resources/views/eventos/publico_lista.html.twig' => 6,
        'resources/views/inscricoes/gestao_lista.html.twig' => 15,
        'resources/views/inscricoes/portal_eventos.html.twig' => 10,
        'resources/views/inscricoes/portal_minhas.html.twig' => 11,
        'resources/views/pagamentos/gestao_lista.html.twig' => 17,
        'resources/views/pagamentos/indisponivel.html.twig' => 1,
        'resources/views/pagamentos/simulado.html.twig' => 5,
        'resources/views/portal/painel.html.twig' => 8,
        'resources/views/site/privacidade.html.twig' => 2,
    ];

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

    public function testEstiloEmbutidoSoDiminui(): void
    {
        $restantes = [];
        foreach (CodigoFonte::arquivos('resources/views', '.twig') as $tela) {
            $quantos = preg_match_all('#\sstyle\s*=|<style\b#i', CodigoFonte::ler($tela));
            if ($quantos > 0) {
                $restantes[$tela] = $quantos;
            }
        }

        self::assertSame(
            self::ESTILOS_A_CONVERTER,
            $restantes,
            'Aparência vem das classes do Bootstrap e de public/assets/clube.css. Nunca aumente os números.',
        );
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
