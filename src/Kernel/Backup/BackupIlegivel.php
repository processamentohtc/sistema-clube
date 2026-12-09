<?php

declare(strict_types=1);

namespace Clube\Kernel\Backup;

/**
 * O arquivo não serve para restaurar. A mensagem diz por quê.
 */
final class BackupIlegivel extends \RuntimeException
{
}
