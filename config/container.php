<?php

declare(strict_types=1);

use Clube\Kernel\Audit\AuditLogger;
use Clube\Kernel\Auth\LimiteDeTentativas;
use Clube\Kernel\Auth\PdoLimiteDeTentativas;
use Clube\Kernel\Config\Config;
use Clube\Modules\Associados\Domain\AssociadoRepository;
use Clube\Modules\Associados\Domain\CategoriaRepository;
use Clube\Modules\Associados\Infrastructure\PdoAssociadoRepository;
use Clube\Modules\Associados\Infrastructure\PdoCategoriaRepository;
use Clube\Modules\Eventos\Domain\EventoRepository;
use Clube\Modules\Eventos\Infrastructure\PdoEventoRepository;
use Clube\Modules\Inscricoes\Domain\InscricaoRepository;
use Clube\Modules\Inscricoes\Infrastructure\PdoInscricaoRepository;
use Clube\Modules\Pagamentos\Domain\GatewayPagamento;
use Clube\Modules\Pagamentos\Domain\PagamentoRepository;
use Clube\Modules\Pagamentos\Infrastructure\GatewayFactory;
use Clube\Modules\Pagamentos\Infrastructure\PdoPagamentoRepository;
use Monolog\Handler\StreamHandler;
use Monolog\Level;
use Monolog\Logger;
use Psr\Log\LoggerInterface;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;

use function DI\autowire;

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

    // Espelho da auditoria em ARQUIVO (rede de segurança / conveniência de dev).
    // A trilha oficial vai para o BANCO SEPARADO via AuditStore (doc 15); este
    // arquivo preserva o evento caso a escrita no banco falhe (reprocessável).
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
        // Preenchida pelo módulo Pagamentos ao ser registrado. Nasce nula para as
        // telas dos outros módulos funcionarem sem ele.
        $twig->addGlobal('pagamentos', null);

        return $twig;
    },

    LimiteDeTentativas::class => autowire(PdoLimiteDeTentativas::class),

    // Contratos de domínio -> implementações de infraestrutura (data-mapper PDO).
    AssociadoRepository::class => autowire(PdoAssociadoRepository::class),
    CategoriaRepository::class => autowire(PdoCategoriaRepository::class),
    EventoRepository::class => autowire(PdoEventoRepository::class),
    InscricaoRepository::class => autowire(PdoInscricaoRepository::class),
    PagamentoRepository::class => autowire(PdoPagamentoRepository::class),

    // Provedor de pagamento escolhido por configuração (config/pagamentos.php).
    GatewayPagamento::class => static fn (GatewayFactory $fabrica): GatewayPagamento => $fabrica->criar(),
];
