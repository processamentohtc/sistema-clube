<?php

declare(strict_types=1);

namespace Clube\Kernel\Config;

/**
 * Configuração da aplicação (data-driven).
 *
 * Carrega todos os arquivos PHP de uma pasta (cada um retorna um array) e
 * disponibiliza o acesso por "notação de ponto" (ex.: `app.debug`).
 */
final class Config
{
    /**
     * @param array<string, mixed> $items
     */
    public function __construct(
        private array $items,
        public readonly string $basePath,
    ) {
    }

    public static function fromDirectory(string $dir, string $basePath): self
    {
        $items = [];
        foreach (glob($dir . '/*.php') ?: [] as $file) {
            $items[basename($file, '.php')] = require $file;
        }

        return new self($items, $basePath);
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $value = $this->items;
        foreach (explode('.', $key) as $segment) {
            if (is_array($value) && array_key_exists($segment, $value)) {
                $value = $value[$segment];
            } else {
                return $default;
            }
        }

        return $value;
    }
}
