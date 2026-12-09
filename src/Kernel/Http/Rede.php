<?php

declare(strict_types=1);

namespace Clube\Kernel\Http;

/**
 * Um conjunto de redes, como "192.168.0.0/24, 10.1.2.3, fd00::/8".
 */
final readonly class Rede
{
    /** @var list<array{string, int}> endereço em binário e quantos bits valem */
    private array $faixas;

    public function __construct(string $redes)
    {
        $faixas = [];
        foreach (array_filter(array_map(trim(...), explode(',', $redes)), static fn (string $r): bool => $r !== '') as $rede) {
            [$endereco, $bits] = array_pad(explode('/', $rede, 2), 2, null);
            $binario = filter_var($endereco, FILTER_VALIDATE_IP) === false ? false : inet_pton((string) $endereco);
            $maximo = $binario === false ? 0 : strlen($binario) * 8;
            if ($binario === false || ($bits !== null && (!ctype_digit($bits) || (int) $bits > $maximo))) {
                throw new \InvalidArgumentException("Rede inválida: {$rede}. Use como 192.168.0.0/24.");
            }
            $faixas[] = [$binario, $bits === null ? $maximo : (int) $bits];
        }
        $this->faixas = $faixas;
    }

    public function vazia(): bool
    {
        return $this->faixas === [];
    }

    public function contem(string $ip): bool
    {
        $binario = filter_var($ip, FILTER_VALIDATE_IP) === false ? false : inet_pton($ip);
        if ($binario === false) {
            return false;
        }
        // IPv4 que chega escrito como IPv6 (::ffff:192.168.0.5).
        if (strlen($binario) === 16 && str_starts_with($binario, str_repeat("\0", 10) . "\xff\xff")) {
            $binario = substr($binario, 12);
        }

        foreach ($this->faixas as [$rede, $bits]) {
            if (strlen($rede) === strlen($binario) && $this->primeirosBits($rede, $bits) === $this->primeirosBits($binario, $bits)) {
                return true;
            }
        }

        return false;
    }

    private function primeirosBits(string $binario, int $bits): string
    {
        $inteiros = substr($binario, 0, intdiv($bits, 8));
        $resto = $bits % 8;

        return $resto === 0 ? $inteiros : $inteiros . (chr(ord($binario[intdiv($bits, 8)]) & (0xFF << (8 - $resto)) & 0xFF));
    }
}
