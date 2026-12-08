<?php

declare(strict_types=1);

namespace Clube\Kernel\Support;

use Clube\Kernel\Config\Config;

/**
 * Endereços dos arquivos de public/assets. O fim do endereço muda com o conteúdo: o
 * navegador pode guardar o arquivo por muito tempo e ainda assim receber a versão nova.
 */
final class Recursos
{
    public const string BOOTSTRAP = 'vendor/bootstrap/5.3.9';
    public const string ICONES = 'vendor/bootstrap-icons/1.13.2/icones.svg';

    /** @var array<string,string> */
    private array $enderecos = [];

    public function __construct(private readonly Config $config)
    {
    }

    public function endereco(string $arquivo): string
    {
        return $this->enderecos[$arquivo] ??= '/assets/' . $arquivo . '?v=' . substr(
            (string) hash_file('xxh3', $this->config->basePath . '/public/assets/' . $arquivo),
            0,
            10,
        );
    }
}
