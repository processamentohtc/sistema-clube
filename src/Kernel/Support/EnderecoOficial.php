<?php

declare(strict_types=1);

namespace Clube\Kernel\Support;

use Clube\Kernel\Config\Config;

/**
 * O endereço do sistema na internet (APP_URL). Todo link que sai daqui por e-mail parte dele, e
 * nunca do que o navegador disse: quem forjasse o cabeçalho Host receberia o link de outra pessoa.
 */
final class EnderecoOficial
{
    private readonly string $url;

    public function __construct(Config $config)
    {
        $url = rtrim(trim((string) $config->get('app.url', '')), '/');
        // Só esquema, nome e porta. Um caminho quebraria os endereços das telas, que começam em "/".
        $this->url = preg_match('#^https?://[a-z0-9.\-]+(:\d{1,5})?$#iD', $url) === 1 ? strtolower($url) : '';
    }

    public function definido(): bool
    {
        return $this->url !== '';
    }

    public function comHttps(): bool
    {
        return str_starts_with($this->url, 'https://');
    }

    /**
     * Nome e, se não for a padrão, porta: como chega no cabeçalho Host.
     */
    public function host(): string
    {
        return (string) preg_replace('#^https?://#', '', $this->url);
    }

    public function completo(string $caminho): string
    {
        if (!$this->definido()) {
            throw new \LogicException('Preencha APP_URL com o endereço do sistema.');
        }

        return $this->url . $caminho;
    }
}
