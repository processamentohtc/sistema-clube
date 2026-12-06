<?php

declare(strict_types=1);

use Clube\Kernel\Audit\AuditLogger;
use Clube\Kernel\Config\Config;
use Monolog\Handler\StreamHandler;
use Monolog\Level;
use Monolog\Logger;
use Psr\Log\LoggerInterface;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;

/**
 * Definições de infraestrutura para o container (PSR-11).
 * O núcleo (ContainerFactory) já registra os serviços do kernel; aqui ficam
 * as escolhas de bibliotecas (log, templates). Trocar uma peça é trocar aqui.
 */
return [
    // Log da aplicação (PSR-3 via Monolog).
    LoggerInterface::class => function (Config $config): LoggerInterface {
        $logger = new Logger('app');
        $logger->pushHandler(new StreamHandler(
            $config->basePath . '/storage/logs/app.log',
            Level::Debug
        ));

        return $logger;
    },

    // Log de AUDITORIA em destino separado do log comum.
    // No MVP evoluirá para BANCO separado (ver especificação, doc 15).
    AuditLogger::class => function (Config $config): AuditLogger {
        $logger = new Logger('auditoria');
        $logger->pushHandler(new StreamHandler(
            $config->basePath . '/storage/logs/audit.log',
            Level::Info
        ));

        return new AuditLogger($logger);
    },

    // Templates (Twig).
    Environment::class => function (Config $config): Environment {
        $loader = new FilesystemLoader($config->basePath . '/resources/views');
        $twig = new Environment($loader, [
            'debug' => (bool) $config->get('app.debug', false),
            'cache' => false,
            'strict_variables' => true,
        ]);
        $twig->addGlobal('app_nome', $config->get('app.name'));

        return $twig;
    },
];
