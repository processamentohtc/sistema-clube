<?php

declare(strict_types=1);

use Clube\Kernel\Audit\AuditLogger;
use Clube\Kernel\Auth\ConfirmacaoDeIdentidade;
use Clube\Kernel\Auth\LimiteDeTentativas;
use Clube\Kernel\Auth\SqlLimiteDeTentativas;
use Clube\Kernel\Config\Config;
use Clube\Kernel\Http\RouteCollector;
use Clube\Kernel\Http\Router;
use Clube\Kernel\Support\AvisosInternos;
use Clube\Kernel\Support\DataPorExtenso;
use Clube\Kernel\Support\Navegacao;
use Clube\Kernel\Support\Recursos;
use Clube\Kernel\Support\Relogio;
use Clube\Modules\Associados\Domain\AssociadoRepository;
use Clube\Modules\Associados\Domain\CategoriaRepository;
use Clube\Modules\Associados\Infrastructure\SqlAssociadoRepository;
use Clube\Modules\Associados\Infrastructure\SqlCategoriaRepository;
use Clube\Modules\Eventos\Domain\EventoRepository;
use Clube\Modules\Eventos\Infrastructure\SqlEventoRepository;
use Clube\Modules\Identidade\Application\ConfirmacaoPorMeio;
use Clube\Modules\Identidade\Domain\Contas;
use Clube\Modules\Identidade\Domain\Credenciais;
use Clube\Modules\Identidade\Domain\ProtetorDeSenha;
use Clube\Modules\Identidade\Infrastructure\MeioSenha;
use Clube\Modules\Identidade\Infrastructure\SqlContas;
use Clube\Modules\Identidade\Infrastructure\SqlCredenciais;
use Clube\Modules\Inscricoes\Domain\InscricaoRepository;
use Clube\Modules\Inscricoes\Domain\InscricoesBarradas;
use Clube\Modules\Inscricoes\Infrastructure\SqlInscricaoRepository;
use Clube\Modules\Inscricoes\Infrastructure\SqlInscricoesBarradas;
use Clube\Modules\Pagamentos\Domain\GatewayPagamento;
use Clube\Modules\Pagamentos\Domain\PagamentoRepository;
use Clube\Modules\Pagamentos\Infrastructure\GatewayFactory;
use Clube\Modules\Pagamentos\Infrastructure\SqlPagamentoRepository;

use function DI\autowire;
use function DI\get;

use Monolog\Handler\StreamHandler;
use Monolog\Level;
use Monolog\Logger;
use Psr\Clock\ClockInterface;
use Psr\Log\LoggerInterface;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;
use Twig\TwigFilter;
use Twig\TwigFunction;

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
    Environment::class => function (
        Config $config,
        AvisosInternos $avisos,
        Navegacao $navegacao,
        Recursos $recursos,
        DataPorExtenso $datas,
        RouteCollector $rotas,
    ): Environment {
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
        // Recados dos módulos para a equipe, mostrados no topo das telas internas.
        $twig->addGlobal('avisos_internos', $avisos);
        $twig->addGlobal('navegacao', $navegacao);
        // recurso('clube.css'): endereço de um arquivo de public/assets.
        $twig->addFunction(new TwigFunction('recurso', $recursos->endereco(...)));
        // tela_existe('/eventos'): só oferece o link se o módulo dono da tela estiver ligado.
        $twig->addFunction(new TwigFunction(
            'tela_existe',
            static fn (string $caminho): bool => (new Router($rotas))->match('GET', $caminho)[0] === Router::FOUND,
        ));
        $twig->addFilter(new TwigFilter('quando', $datas->quando(...)));
        $twig->addFilter(new TwigFilter('dia', $datas->dia(...)));

        return $twig;
    },

    LimiteDeTentativas::class => autowire(SqlLimiteDeTentativas::class),
    ClockInterface::class => autowire(Relogio::class),

    // Identidade: quem é a pessoa e como ela confirma ser ela mesma.
    Contas::class => autowire(SqlContas::class),
    Credenciais::class => autowire(SqlCredenciais::class),
    ProtetorDeSenha::class => get(MeioSenha::class),
    ConfirmacaoDeIdentidade::class => autowire(ConfirmacaoPorMeio::class),

    // Contratos de domínio -> implementações de infraestrutura (data-mapper PDO).
    AssociadoRepository::class => autowire(SqlAssociadoRepository::class),
    CategoriaRepository::class => autowire(SqlCategoriaRepository::class),
    EventoRepository::class => autowire(SqlEventoRepository::class),
    InscricaoRepository::class => autowire(SqlInscricaoRepository::class),
    InscricoesBarradas::class => autowire(SqlInscricoesBarradas::class),
    PagamentoRepository::class => autowire(SqlPagamentoRepository::class),

    // Provedor de pagamento escolhido por configuração (config/pagamentos.php).
    GatewayPagamento::class => static fn (GatewayFactory $fabrica): GatewayPagamento => $fabrica->criar(),
];
