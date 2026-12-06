<?php

declare(strict_types=1);

namespace Clube\Kernel\Audit;

/**
 * Interpreta o cabeçalho User-Agent para a auditoria legível (doc 15, §2):
 * sistema operacional, navegador (com versão) e tipo de dispositivo.
 *
 * Heurística deliberadamente simples e sem dependências — cobre os casos
 * comuns (Windows/macOS/Linux/Android/iOS; Chrome/Edge/Firefox/Safari/Opera).
 * O User-Agent BRUTO é guardado à parte, para perícia.
 */
final class UserAgentParser
{
    /**
     * @return array{so:string, navegador:string, dispositivo:string}
     */
    public function interpretar(string $userAgent): array
    {
        return [
            'so' => $this->sistemaOperacional($userAgent),
            'navegador' => $this->navegador($userAgent),
            'dispositivo' => $this->dispositivo($userAgent),
        ];
    }

    private function sistemaOperacional(string $ua): string
    {
        return match (true) {
            str_contains($ua, 'Windows NT 10.0') => 'Windows 10/11',
            str_contains($ua, 'Windows NT 6.3') => 'Windows 8.1',
            str_contains($ua, 'Windows') => 'Windows',
            str_contains($ua, 'iPhone'), str_contains($ua, 'iPad') => 'iOS',
            str_contains($ua, 'Android') => 'Android',
            str_contains($ua, 'Mac OS X') => 'macOS',
            str_contains($ua, 'Linux') => 'Linux',
            default => 'Desconhecido',
        };
    }

    private function navegador(string $ua): string
    {
        // Ordem importa: Edge/Opera também contêm "Chrome"; Chrome contém "Safari".
        // Cada marcador aponta o token onde está a versão (no Safari é "Version").
        foreach ([
            'Edg' => ['Edge', 'Edg'],
            'OPR' => ['Opera', 'OPR'],
            'Firefox' => ['Firefox', 'Firefox'],
            'Chrome' => ['Chrome', 'Chrome'],
            'Safari' => ['Safari', 'Version'],
        ] as $marcador => [$nome, $tokenVersao]) {
            if (str_contains($ua, $marcador)) {
                $versao = $this->versao($ua, $tokenVersao);

                return $versao !== null ? $nome . ' ' . $versao : $nome;
            }
        }

        return 'Desconhecido';
    }

    private function versao(string $ua, string $marcador): ?string
    {
        if (preg_match('#' . preg_quote($marcador, '#') . '/(\d+)#', $ua, $m) === 1) {
            return $m[1];
        }

        return null;
    }

    private function dispositivo(string $ua): string
    {
        return match (true) {
            str_contains($ua, 'iPad'), str_contains($ua, 'Tablet') => 'Tablet',
            str_contains($ua, 'Mobile'), str_contains($ua, 'iPhone'), str_contains($ua, 'Android') => 'Celular',
            $ua === '', $ua === 'desconhecido' => 'Desconhecido',
            default => 'Desktop',
        };
    }
}
