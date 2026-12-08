<?php

declare(strict_types=1);

/**
 * Processo separado que grava na trilha, para o teste de gravações simultâneas. Recebe a
 * configuração do banco e quantos registros gravar.
 */

use Clube\Kernel\Audit\AccessOccurred;
use Clube\Kernel\Audit\AuditStore;
use Clube\Kernel\Config\Config;
use Clube\Kernel\Container\ContainerFactory;

require dirname(__DIR__, 3) . '/vendor/autoload.php';

[, $nome, $quantos] = $_SERVER['argv'];
/** @var array{dsn:string, user:string, pass:string} $banco */
$banco = json_decode((string) getenv('TRILHA_BANCO'), true, flags: JSON_THROW_ON_ERROR);
$store = ContainerFactory::create(new Config(['auditoria' => $banco], dirname(__DIR__, 3)))->get(AuditStore::class);
for ($i = 1; $i <= (int) $quantos; $i++) {
    $store->registrarAcesso(new AccessOccurred('GET', '/x', 403, $nome . '-' . $i, '127.0.0.1', 'teste'));
}
