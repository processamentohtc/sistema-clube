<?php

declare(strict_types=1);

namespace Clube\Kernel\Backup;

use Clube\Kernel\Config\Config;

/**
 * Com ela se fazem e se abrem os backups. Se for perdida, eles não servem para nada: guarde-a
 * também fora do servidor.
 */
final readonly class ChaveDeBackup
{
    public string $binaria;

    public function __construct(#[\SensitiveParameter] string $texto)
    {
        if (preg_match('/^[a-f0-9]{64}$/D', $texto) !== 1) {
            throw new \InvalidArgumentException('BACKUP_CHAVE vazia ou errada. Crie uma com: php bin/console backup:chave');
        }
        $this->binaria = (string) hex2bin($texto);
    }

    public static function daConfiguracao(Config $config): self
    {
        return new self((string) $config->get('backup.chave', ''));
    }

    public static function nova(): string
    {
        return bin2hex(random_bytes(32));
    }
}
